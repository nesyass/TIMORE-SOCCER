<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureStudent
{
    public function handle(Request $request, Closure $next)
    {
        $account = $request->user('student');

        if ($account === null) {
            abort_if($request->expectsJson(), 401);

            if ($request->isMethod('GET')) {
                $request->session()->put('url.intended', $request->getRequestUri());
            }

            return redirect()->route('login');
        }

        $student = $account->student()->first();
        $guard = Auth::guard('student');
        $fingerprint = $account->sessionPasswordFingerprint();
        $stored = $request->session()->get('student.password_fingerprint');
        $passwordChanged = ($stored !== null || $request->session()->has($guard->getName()))
            && (! is_string($stored) || ! hash_equals($fingerprint, $stored));
        if ($passwordChanged || $student === null || $student->section !== 'students' || $student->status !== 'active') {
            $guard->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'login' => $passwordChanged
                    ? 'Kata sandi sudah berubah. Masuk lagi dengan kata sandi yang baru.'
                    : 'Akun siswa sedang tidak aktif. Hubungi admin Timore Soccer School.',
            ]);
        }

        $account->setRelation('student', $student);
        $request->session()->put('student.password_fingerprint', $fingerprint);
        if ($account->must_change_password && ! $request->routeIs('portal.password.setup', 'portal.password')) {
            abort_if($request->expectsJson(), 403, 'Buat kata sandi baru untuk melanjutkan.');

            return redirect()->route('portal.password.setup')->header('Cache-Control', 'private, no-store');
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
