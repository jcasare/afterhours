<?php

namespace App\Providers;

use App\Domains\Identity\Contracts\ProviderTokenVerifier;
use App\Domains\Identity\Contracts\SmsSender;
use App\Domains\Identity\Federation\JwksProviderTokenVerifier;
use App\Domains\Identity\Sms\LogSmsSender;
use App\Domains\Identity\Support\PhoneNumber;
use App\Domains\Messaging\Models\Message;
use App\Domains\Social\Models\Comment;
use App\Domains\Social\Models\Post;
use App\Models\PersonalAccessToken;
use App\Domains\Clubs\Models\Club;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SmsSender::class, fn () => match (config('services.sms.driver')) {
            'log' => new LogSmsSender,
            default => throw new \InvalidArgumentException('Unknown SMS driver: '.config('services.sms.driver')),
        });

        $this->app->bind(ProviderTokenVerifier::class, fn () => new JwksProviderTokenVerifier([
            'google' => config('services.google.client_ids'),
            'apple' => config('services.apple.client_ids'),
        ]));
    }

    /** Fail closed: a misconfigured production deploy should not start at all. */
    private function refuseUnsafeProductionConfig(): void
    {
        if (! $this->app->isProduction()) {
            return;
        }

        $problems = array_filter([
            config('app.debug') ? 'APP_DEBUG must be false' : null,
            config('services.sms.driver') === 'log' ? 'SMS_DRIVER=log writes sign-in codes to logs' : null,
            config('auth.expose_codes') ? 'AUTH_EXPOSE_CODES must be false' : null,
            empty(config('app.key')) ? 'APP_KEY is missing' : null,
        ]);

        if ($problems) {
            throw new \RuntimeException('Unsafe production configuration: '.implode('; ', $problems));
        }
    }

    /** Same key for every spelling of a destination, so "024..." and "+233 24..." share one budget. */
    private static function destinationKey(Request $request): string
    {
        $raw = trim((string) ($request->input('identifier') ?? $request->input('email')));
        $phone = $request->input('channel') === 'phone' ? PhoneNumber::normalize($raw) : null;

        return $phone ?? strtolower(ltrim($raw, '@'));
    }

    public function boot(): void
    {
        $this->refuseUnsafeProductionConfig();
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        // Stable names in morph columns (reports, interaction events, tokens) instead of class names.
        Relation::enforceMorphMap([
            'user' => User::class,
            'post' => Post::class,
            'comment' => Comment::class,
            'message' => Message::class,
            'club' => Club::class,
        ]);

        // Locally, devices reach the API by LAN IP or 10.0.2.2, so media URLs follow the host they called.
        if ($this->app->isLocal() && ! $this->app->runningInConsole()) {
            config(['filesystems.disks.public.url' => request()->getSchemeAndHttpHost().'/storage']);
        }

        RateLimiter::for('auth-code', fn (Request $request) => [
            // Per destination, so one number or inbox can't be flooded from many IPs.
            Limit::perHour(6)->by('dest:'.self::destinationKey($request)),
            Limit::perHour(30)->by('ip:'.$request->ip()),
        ]);

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(180)->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        RateLimiter::for('posting', fn (Request $request) => Limit::perHour(20)->by($request->user()?->id));
        RateLimiter::for('commenting', fn (Request $request) => Limit::perHour(120)->by($request->user()?->id));
        RateLimiter::for('messaging', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id));
        RateLimiter::for('conversations', fn (Request $request) => Limit::perHour(30)->by($request->user()?->id));
        RateLimiter::for('signals', fn (Request $request) => Limit::perMinute(30)->by($request->user()?->id));

        RateLimiter::for('lookups', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));
    }
}
