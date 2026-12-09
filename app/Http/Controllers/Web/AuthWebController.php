<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthWebController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect('/admin');
        }

        return view('pages.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:80'],
            'password' => ['required', 'string', 'max:200'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $user = Pengguna::where('username', $credentials['username'])->first();
        if (!$user || !$user->status_aktif || !Hash::check($credentials['password'], $user->password_hash)) {
            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'Username atau kata sandi tidak valid, atau akun nonaktif.']);
        }

        Auth::login($user);
        $request->session()->regenerate();

        AuditLogger::log(
            'LOGIN',
            'pengguna',
            $user->pengguna_id,
            "Login administrator (Web MVC) oleh {$user->username}.",
            null,
            $user->pengguna_id
        );

        return redirect()->intended('/admin')
            ->with('success', "Selamat datang, {$user->nama_tampilan} ({$user->role}).");
    }

    public function logout(Request $request): RedirectResponse
    {
        $userId = Auth::id();
        if ($userId) {
            AuditLogger::log('LOGOUT', 'pengguna', $userId, 'Logout administrator (Web MVC).', null, $userId);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/dashboard')->with('success', 'Anda telah keluar dari sesi administrator.');
    }
}
