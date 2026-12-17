<?php

namespace App\Providers;

use App\Models\GamePlayer;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request): array {
            $principal = $request->user();
            $principalId = $principal?->getAuthIdentifier();
            $rateLimitKey = $principal instanceof GamePlayer
                ? 'game-player:'.$principalId
                : 'user:'.$principalId;

            return [
                Limit::perMinute(120)->by($principalId === null
                    ? 'guest:'.$request->ip()
                    : $rateLimitKey),
                Limit::perMinute(600)->by('ip:'.$request->ip()),
            ];
        });

        ResetPassword::createUrlUsing(function (object $notifiable, string $token) {
            $baseUrl = rtrim(config('app.frontend_url'), '/');
            $query = http_build_query(['email' => $notifiable->getEmailForPasswordReset()]);

            return $baseUrl.'/password-reset/'.rawurlencode($token).'?'.$query;
        });
    }
}
