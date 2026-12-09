<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:80'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $user = Pengguna::where('username', $credentials['username'])->first();
        if (!$user || !$user->status_aktif || !Hash::check($credentials['password'], $user->password_hash)) {
            return response()->json([
                'message' => 'Username atau kata sandi tidak valid, atau akun nonaktif.',
            ], 401);
        }

        Auth::login($user);
        $request->session()->regenerate();

        AuditLogger::log('LOGIN', 'pengguna', $user->pengguna_id, "Login administrator oleh {$user->username}.", null, $user->pengguna_id);

        return response()->json([
            'user' => $this->serializeUser($user),
            'csrf_token' => csrf_token(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $userId = Auth::id();
        if ($userId) {
            AuditLogger::log('LOGOUT', 'pengguna', $userId, 'Logout administrator.', null, $userId);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'message' => 'Sesi administrator berakhir.',
            'csrf_token' => csrf_token(),
        ]);
    }

    public function me(): JsonResponse
    {
        /** @var Pengguna|null $user */
        $user = Auth::user();
        if (!$user) {
            return response()->json(['authenticated' => false, 'user' => null]);
        }

        return response()->json([
            'authenticated' => true,
            'user' => $this->serializeUser($user),
        ]);
    }

    private function serializeUser(Pengguna $user): array
    {
        return [
            'pengguna_id' => $user->pengguna_id,
            'username' => $user->username,
            'nama_tampilan' => $user->nama_tampilan,
            'role' => $user->role,
            'izin_data' => $user->izin_data,
            'izin_metode' => $user->izin_metode,
        ];
    }
}
