<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParameterPerhitungan extends Model
{
    protected $table = 'parameter_perhitungan';
    protected $primaryKey = 'parameter_id';

    protected $fillable = [
        'kode_parameter', 'nilai', 'satuan', 'berlaku_mulai',
        'berlaku_sampai', 'sumber_id', 'versi', 'is_active', 'catatan',
    ];

    protected $casts = [
        'nilai' => 'float',
        'berlaku_mulai' => 'integer',
        'berlaku_sampai' => 'integer',
        'is_active' => 'boolean',
    ];

    public function sumber(): BelongsTo
    {
        return $this->belongsTo(SumberData::class, 'sumber_id', 'sumber_id');
    }
}
