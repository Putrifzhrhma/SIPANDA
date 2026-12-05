<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Penduduk extends Model
{
    protected $table = 'penduduk';
    protected $primaryKey = 'penduduk_id';

    protected $fillable = [
        'wilayah_id', 'periode_id', 'sumber_id', 'batch_id',
        'jumlah_jiwa', 'status_data', 'catatan',
    ];

    protected $casts = [
        'jumlah_jiwa' => 'integer',
    ];

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'wilayah_id', 'wilayah_id');
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class, 'periode_id', 'periode_id');
    }

    public function sumber(): BelongsTo
    {
        return $this->belongsTo(SumberData::class, 'sumber_id', 'sumber_id');
    }
}
