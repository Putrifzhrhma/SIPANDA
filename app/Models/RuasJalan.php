<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RuasJalan extends Model
{
    protected $table = 'ruas_jalan';
    protected $primaryKey = 'jalan_id';

    protected $fillable = [
        'osm_id', 'kelas_jalan', 'nama_jalan', 'ref',
        'geom_json', 'panjang_km', 'network_version', 'sumber_id',
    ];

    protected $casts = [
        'panjang_km' => 'float',
    ];

    public function sumber(): BelongsTo
    {
        return $this->belongsTo(SumberData::class, 'sumber_id', 'sumber_id');
    }
}
