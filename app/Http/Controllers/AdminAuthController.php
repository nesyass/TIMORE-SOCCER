<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
    public function updateProfile(Request $request)
    {
        $admin = $request->user('web');
        $changePassword = $request->input('change') === 'password';
        $rules = $changePassword ? [
            'password' => ['required', 'string', 'min:12', 'max:72', 'confirmed', 'different:current_password'],
            'username' => ['prohibited'],
        ] : [
            'username' => ['required', 'string', 'min:4', 'max:50', 'regex:/^[a-zA-Z0-9][a-zA-Z0-9._-]*$/D',
                Rule::unique('users')->ignore($admin), Rule::unique('student_accounts', 'username')],
            'password' => ['prohibited'],
        ];
        $data = $request->validate([
            'change' => ['required', Rule::in(['password', 'username'])],
            'current_password' => ['required', 'string', 'current_password:web'],
            ...$rules,
        ], [
            'current_password.required' => 'Masukkan sandi saat ini.',
            'current_password.current_password' => 'Sandi saat ini salah.',
            'username.required' => 'Isi username baru.',
            'username.min' => 'Username minimal 4 karakter.',
            'username.unique' => 'Username sudah digunakan.',
            'username.regex' => 'Awali dengan huruf atau angka. Gunakan huruf, angka, titik, garis bawah atau tanda hubung.',
            'password.required' => 'Masukkan sandi baru.',
            'password.confirmed' => 'Konfirmasi sandi belum cocok.',
            'password.different' => 'Pilih sandi yang berbeda dari sandi lama.',
            'password.min' => 'Sandi baru minimal 12 karakter.',
        ]);

        if ($changePassword) {
            if (config('hashing.driver') === 'bcrypt' && strlen($data['password']) > 72) {
                throw \Illuminate\Validation\ValidationException::withMessages(['password' => 'Sandi baru maksimal 72 byte.']);
            }
            $admin->password = \Illuminate\Support\Facades\Hash::make($data['password']);
        } else {
            $admin->username = $data['username'];
        }
        $admin->save();
        $request->session()->regenerate(true);
        $request->session()->put('admin.password_fingerprint', Auth::guard('web')->hashPasswordForCookie($admin->getAuthPassword()));

        return redirect()->route('admin.profile.edit', ['edit'=>$data['change']])
            ->with('success', $changePassword ? 'Sandi admin berhasil diubah.' : 'Username admin berhasil diubah.');
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();


        return redirect()->route('login');
    }
}
