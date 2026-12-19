<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->environment('production') || env('VERCEL') || isset($_SERVER['VERCEL'])) {
            URL::forceScheme('https');
        }

        foreach (['admin-login' => 'email', 'student-login' => 'login'] as $limiter => $field) {
            RateLimiter::for($limiter, function (Request $request) use ($field): array {
                $limits = [Limit::perMinute(6)->by('ip:'.$request->ip())];
                $identity = $request->input($field);

                if (is_string($identity) && trim($identity) !== '') {
                    $identity = Str::lower(trim($identity));
                    $limits[] = Limit::perMinute(20)->by('account:'.hash('sha256', $identity));
                }

                return $limits;
            });
        }
    }
}
