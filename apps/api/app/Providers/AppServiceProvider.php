<?php

namespace App\Providers;

use App\Domains\Identity\Contracts\GoogleTokenVerifier;
use App\Domains\Identity\Contracts\SmsSender;
use App\Domains\Identity\Google\JwksGoogleTokenVerifier;
use App\Domains\Identity\Sms\LogSmsSender;
use Illuminate\Cache\RateLimiting\Limit;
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

        $this->app->bind(GoogleTokenVerifier::class, fn () => new JwksGoogleTokenVerifier(
            config('services.google.client_ids'),
        ));
    }

    public function boot(): void
    {
        RateLimiter::for('auth-code', fn (Request $request) => [
            // Per destination, so one number or inbox can't be flooded from many IPs.
            Limit::perHour(6)->by('dest:'.strtolower((string) ($request->input('identifier') ?? $request->input('email')))),
            Limit::perHour(30)->by('ip:'.$request->ip()),
        ]);

        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        RateLimiter::for('lookups', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));
    }
}
