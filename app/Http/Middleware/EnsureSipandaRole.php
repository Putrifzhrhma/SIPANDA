<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSipandaRole
{
    public function handle(Request $request, Closure $next, string $permission = 'data'): Response
    {
        $user = Auth::user();
        if (!$user || !$user->status_aktif) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Autentikasi administrator diperlukan untuk mengakses fitur ini.',
                ], 401);
            }

            return redirect()->guest(route('login'))
                ->with('error', 'Silakan login sebagai administrator terlebih dahulu.');
        }

        $allowed = match ($permission) {
            'metode' => $user->canManageMethods(),
            default => $user->canManageData(),
        };

        if (!$allowed) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => "Akun Anda ({$user->role}) tidak memiliki izin '{$permission}' untuk melakukan perubahan ini.",
                ], 403);
            }

            return redirect()->route('dashboard')
                ->with('error', "Akun Anda ({$user->role}) tidak memiliki izin '{$permission}'.");
        }

        return $next($request);
    }
}
