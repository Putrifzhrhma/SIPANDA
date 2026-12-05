<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HasilNeraca extends Model
{
    protected $table = 'hasil_neraca';
    protected $primaryKey = 'hasil_neraca_id';

    protected $fillable = [
        'wilayah_id', 'periode_id', 'produksi_gkg_ton', 'produksi_beras_ton',
        'jumlah_penduduk', 'konsumsi_kg', 'kebutuhan_ton', 'neraca_ton',
        'rasio', 'kelas_p5', 'status_neraca', 'status_data_periode',
        'status_konsumsi', 'parameter_version', 'calculated_at',
    ];

    protected $casts = [
        'produksi_gkg_ton' => 'float',
        'produksi_beras_ton' => 'float',
        'jumlah_penduduk' => 'integer',
        'konsumsi_kg' => 'float',
        'kebutuhan_ton' => 'float',
        'neraca_ton' => 'float',
        'rasio' => 'float',
        'kelas_p5' => 'integer',
        'calculated_at' => 'datetime',
    ];

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'wilayah_id', 'wilayah_id');
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class, 'periode_id', 'periode_id');
    }
}
