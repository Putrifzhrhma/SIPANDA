<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BobotKriteria extends Model
{
    protected $table = 'bobot_kriteria';
    protected $primaryKey = 'bobot_id';

    protected $fillable = [
        'model_id', 'kode_kriteria', 'nama_kriteria', 'bobot',
        'arah_pengaruh', 'metode_normalisasi', 'satuan', 'catatan',
    ];

    protected $casts = [
        'bobot' => 'float',
    ];

    public function model(): BelongsTo
    {
        return $this->belongsTo(ModelSkoring::class, 'model_id', 'model_id');
    }
}
