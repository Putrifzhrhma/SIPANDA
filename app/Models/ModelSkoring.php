<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ModelSkoring extends Model
{
    protected $table = 'model_skoring';
    protected $primaryKey = 'model_id';

    protected $fillable = [
        'nama_model', 'versi', 'metode', 'periode_acuan',
        'batas_rendah_maks', 'batas_sedang_maks', 'status_persetujuan',
        'disetujui_oleh', 'disetujui_pada', 'catatan', 'is_active',
    ];

    protected $casts = [
        'batas_rendah_maks' => 'float',
        'batas_sedang_maks' => 'float',
        'disetujui_pada' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function bobotKriteria(): HasMany
    {
        return $this->hasMany(BobotKriteria::class, 'model_id', 'model_id');
    }

    public function hasilSkoring(): HasMany
    {
        return $this->hasMany(HasilSkoring::class, 'model_id', 'model_id');
    }

    public function isApproved(): bool
    {
        return $this->status_persetujuan === 'DISETUJUI';
    }
}
