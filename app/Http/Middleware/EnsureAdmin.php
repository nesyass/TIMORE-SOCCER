<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class EnsureAdmin
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user('web');

        abort_if($user === null && $request->expectsJson(), 401);
        abort_unless($user?->is_admin, 403);

        $guard = Auth::guard('web');
        $fingerprint = $guard->hashPasswordForCookie($user->getAuthPassword());
        $stored = $request->session()->get('admin.password_fingerprint');
        if (($stored !== null || $request->session()->has($guard->getName()))
            && (! is_string($stored) || ! hash_equals($fingerprint, $stored))) {
            $guard->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            abort_if($request->expectsJson(), 401);

            return redirect()->route('admin.login')->withErrors(['email' => 'Silakan masuk kembali.']);
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');
        return $response;
    }
}
