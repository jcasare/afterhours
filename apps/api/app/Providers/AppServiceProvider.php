<?php

namespace App\Providers;

use App\Domains\Identity\Contracts\ProviderTokenVerifier;
use App\Domains\Identity\Contracts\SmsSender;
use App\Domains\Identity\Federation\JwksProviderTokenVerifier;
use App\Domains\Identity\Sms\LogSmsSender;
use App\Domains\Social\Models\Comment;
use App\Domains\Social\Models\Post;
use App\Models\User;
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

    public function boot(): void
    {
        // Stable names in morph columns (reports, interaction events, tokens) instead of class names.
        Relation::enforceMorphMap([
            'user' => User::class,
            'post' => Post::class,
            'comment' => Comment::class,
        ]);

        // Locally, devices reach the API by LAN IP or 10.0.2.2, so media URLs follow the host they called.
        if ($this->app->isLocal() && ! $this->app->runningInConsole()) {
            config(['filesystems.disks.public.url' => request()->getSchemeAndHttpHost().'/storage']);
        }

        RateLimiter::for('auth-code', fn (Request $request) => [
            // Per destination, so one number or inbox can't be flooded from many IPs.
            Limit::perHour(6)->by('dest:'.strtolower((string) ($request->input('identifier') ?? $request->input('email')))),
            Limit::perHour(30)->by('ip:'.$request->ip()),
        ]);

        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        RateLimiter::for('posting', fn (Request $request) => Limit::perHour(20)->by($request->user()?->id));
        RateLimiter::for('commenting', fn (Request $request) => Limit::perHour(120)->by($request->user()?->id));
        RateLimiter::for('signals', fn (Request $request) => Limit::perMinute(30)->by($request->user()?->id));

        RateLimiter::for('lookups', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));
    }
}
