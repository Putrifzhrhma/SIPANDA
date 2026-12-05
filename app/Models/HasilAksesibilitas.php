<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HasilAksesibilitas extends Model
{
    protected $table = 'hasil_aksesibilitas';
    protected $primaryKey = 'akses_id';

    protected $fillable = [
        'wilayah_id', 'fasilitas_id', 'jenis_fasilitas', 'jarak_km',
        'geom_rute_json', 'titik_asal_metode', 'titik_asal_lng',
        'titik_asal_lat', 'network_version', 'metode',
        'tanggal_hitung', 'status_rute', 'catatan',
    ];

    protected $casts = [
        'jarak_km' => 'float',
        'titik_asal_lng' => 'float',
        'titik_asal_lat' => 'float',
        'tanggal_hitung' => 'datetime',
    ];

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'wilayah_id', 'wilayah_id');
    }

    public function fasilitas(): BelongsTo
    {
        return $this->belongsTo(Fasilitas::class, 'fasilitas_id', 'fasilitas_id');
    }
}
