<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Fasilitas extends Model
{
    protected $table = 'fasilitas';
    protected $primaryKey = 'fasilitas_id';

    protected $fillable = [
        'kode_fasilitas', 'nama', 'jenis', 'wilayah_id', 'sumber_id',
        'longitude', 'latitude', 'koordinat_status', 'status_verifikasi',
        'status_aktif', 'sumber_koordinat', 'catatan', 'url_bukti', 'tanggal_verifikasi',
    ];

    protected $casts = [
        'longitude' => 'float',
        'latitude' => 'float',
        'tanggal_verifikasi' => 'date',
    ];

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'wilayah_id', 'wilayah_id');
    }

    public function sumber(): BelongsTo
    {
        return $this->belongsTo(SumberData::class, 'sumber_id', 'sumber_id');
    }

    public function hasCoordinates(): bool
    {
        return $this->longitude !== null && $this->latitude !== null;
    }
}
