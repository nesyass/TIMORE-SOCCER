<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminAuthController extends \App\Http\Controllers\Controller
{
    public function showLogin(Request $request)
    {
        if ($request->user('web')?->is_admin) {
            return redirect()->route('admin.dashboard');
        }

        return response()->view('admin.login')->header('Cache-Control', 'private, no-store');
    }
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);
        $guard = Auth::guard('web');
        if ($guard->attempt($credentials + ['is_admin' => true])) {
            $request->session()->regenerate(true);
            $request->session()->put('admin.password_fingerprint', $guard->hashPasswordForCookie($guard->user()->getAuthPassword()));
            return redirect()->route('admin.dashboard');
        }
        return back()->withErrors(['email'=>'Email atau password tidak sesuai.'])->onlyInput('email');
    }
    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();


        return redirect()->route('admin.login');
    }
}
