<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SumberData extends Model
{
    protected $table = 'sumber_data';
    protected $primaryKey = 'sumber_id';

    protected $fillable = [
        'kode_sumber', 'nama_dataset', 'instansi', 'url', 'tanggal_akses',
        'periode_cakupan', 'cakupan', 'satuan', 'status_data', 'lisensi_catatan', 'is_open_required',
    ];

    protected $casts = [
        'tanggal_akses' => 'date',
        'is_open_required' => 'boolean',
    ];
}
