<?php

namespace App\Providers;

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
        ResetPassword::createUrlUsing(function (object $notifiable, string $token) {
            return config('app.url').'/auth/reset-password?token='.$token.'&email='.urlencode($notifiable->getEmailForPasswordReset());
        });

        RateLimiter::for('chatbot', function (Request $request): array {
            $identifier = $request->user()?->id
                ? 'chatbot:user:'.$request->user()->id
                : 'chatbot:ip:'.$request->ip();

            return [
                Limit::perHour((int) config('services.gemini.rate_limit_hourly', 8))->by($identifier),
                Limit::perDay((int) config('services.gemini.rate_limit_daily', 40))->by($identifier),
            ];
        });
    }
}
