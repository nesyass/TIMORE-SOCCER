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
                $request->session()->put('url.intended', $request->fullUrl());
            }

            return redirect()->route('login');
        }

        $student = $account->student()->first();
        if ($student === null || $student->section !== 'students' || $student->status !== 'active') {
            Auth::guard('student')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'login' => 'Akun siswa sedang tidak aktif. Hubungi admin Timore Soccer School.',
            ]);
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
