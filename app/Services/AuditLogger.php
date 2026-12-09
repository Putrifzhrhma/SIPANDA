<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    public static function log(
        string $aksi,
        string $entitas,
        string|int|null $entitasId,
        string $ringkasan,
        ?array $detail = null,
        ?int $penggunaId = null,
    ): AuditLog {
        return AuditLog::create([
            'pengguna_id' => $penggunaId ?? Auth::id(),
            'aksi' => $aksi,
            'entitas' => $entitas,
            'entitas_id' => $entitasId !== null ? (string) $entitasId : null,
            'waktu' => now(),
            'ringkasan_perubahan' => $ringkasan,
            'detail_json' => $detail ? json_encode($detail, JSON_UNESCAPED_UNICODE) : null,
            'ip_address' => request()?->ip(),
        ]);
    }
}
