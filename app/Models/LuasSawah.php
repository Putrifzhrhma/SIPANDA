<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LuasSawah extends Model
{
    protected $table = 'luas_sawah';
    protected $primaryKey = 'sawah_id';

    protected $fillable = [
        'wilayah_id', 'periode_id', 'sumber_id', 'batch_id',
        'luas_baku_ha', 'tanggal_snapshot', 'status_data',
    ];

    protected $casts = [
        'luas_baku_ha' => 'float',
        'tanggal_snapshot' => 'date',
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
