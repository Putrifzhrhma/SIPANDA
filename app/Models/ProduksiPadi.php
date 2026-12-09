<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProduksiPadi extends Model
{
    protected $table = 'produksi_padi';
    protected $primaryKey = 'produksi_id';

    protected $fillable = [
        'wilayah_id', 'periode_id', 'sumber_id', 'batch_id',
        'produksi_gkg_ton', 'status_data', 'catatan',
    ];

    protected $casts = [
        'produksi_gkg_ton' => 'float',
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
