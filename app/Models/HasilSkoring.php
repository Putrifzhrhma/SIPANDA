<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HasilSkoring extends Model
{
    protected $table = 'hasil_skoring';
    protected $primaryKey = 'skor_id';

    protected $fillable = [
        'wilayah_id', 'periode_id', 'model_id', 'nilai_skor',
        'kelas', 'rincian_normalisasi', 'calculated_at',
    ];

    protected $casts = [
        'nilai_skor' => 'float',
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

    public function model(): BelongsTo
    {
        return $this->belongsTo(ModelSkoring::class, 'model_id', 'model_id');
    }
}
