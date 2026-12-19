<?php

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustHosts(
            at: function (): array {
                $hosts = array_filter([
                    parse_url((string) config('app.url'), PHP_URL_HOST),
                    env('VERCEL_PROJECT_PRODUCTION_URL'),
                    env('VERCEL_BRANCH_URL'),
                    env('VERCEL_URL'),
                ]);

                return array_values(array_map(
                    fn (string $host): string => '^'.preg_quote($host, '/').'$',
                    array_unique($hosts),
                ));
            },
            subdomains: false,
        );
        $rawProxies = trim((string) env('TRUSTED_PROXIES', env('VERCEL') ? '*' : '127.0.0.1,::1'));
        $proxies = ($rawProxies === '*' || $rawProxies === '**')
            ? $rawProxies
            : preg_split('/\s*,\s*/', $rawProxies, -1, PREG_SPLIT_NO_EMPTY);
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

if (env('VERCEL') || isset($_SERVER['VERCEL'])) {
    $storagePath = (string) env('LARAVEL_STORAGE_PATH', '/tmp/storage');
    foreach ([
        $storagePath.'/app/private',
        $storagePath.'/app/public',
        $storagePath.'/framework/cache/data',
        $storagePath.'/framework/sessions',
        $storagePath.'/framework/views',
        $storagePath.'/logs',
    ] as $directory) {
        if (!is_dir($directory)) {
            @mkdir($directory, 0755, true);
        }
    }
    $app->useStoragePath($storagePath);
}

return $app;
