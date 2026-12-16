<?php

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustHosts(
            at: fn () => ['^'.preg_quote((string) parse_url(config('app.url'), PHP_URL_HOST), '/').'$'],
            subdomains: false,
        );
        $proxies = preg_split('/\s*,\s*/', (string) env('TRUSTED_PROXIES', '127.0.0.1,::1'), -1, PREG_SPLIT_NO_EMPTY);
        $middleware->trustProxies(
            at: $proxies,
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO,
        );
        $middleware->encryptCookies(except: ['admin_timezone']);
        $middleware->append(SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $exception, Request $request) {
            if ($exception->getStatusCode() === 419 && $request->routeIs('login.submit') && !$request->expectsJson()) {
                return redirect()->route('login')->withErrors([
                    'login' => 'Sesi masuk sudah berubah. Silakan masukkan kembali kata sandi.',
                ])->onlyInput('login');
            }
        });
        $exceptions->dontFlash(['nik', 'nomor_kk']);
    })
    ->create();
