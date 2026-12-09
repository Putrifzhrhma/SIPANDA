<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KonsumsiPerkapita extends Model
{
    protected $table = 'konsumsi_perkapita';
    protected $primaryKey = 'konsumsi_id';

    protected $fillable = [
        'periode_id', 'sumber_id', 'batch_id', 'konsumsi_kg',
        'level_data', 'status_asumsi', 'status_data', 'keterangan',
    ];

    protected $casts = [
        'konsumsi_kg' => 'float',
        'status_asumsi' => 'boolean',
    ];

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class, 'periode_id', 'periode_id');
    }

    public function sumber(): BelongsTo
    {
        return $this->belongsTo(SumberData::class, 'sumber_id', 'sumber_id');
    }
}
