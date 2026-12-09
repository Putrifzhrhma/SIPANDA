<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $table = 'audit_log';
    protected $primaryKey = 'audit_id';

    protected $fillable = [
        'pengguna_id', 'aksi', 'entitas', 'entitas_id',
        'waktu', 'ringkasan_perubahan', 'detail_json', 'ip_address',
    ];

    protected $casts = [
        'waktu' => 'datetime',
    ];

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id', 'pengguna_id');
    }
}
