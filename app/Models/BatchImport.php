<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BatchImport extends Model
{
    protected $table = 'batch_import';
    protected $primaryKey = 'batch_id';

    protected $fillable = [
        'pengguna_id', 'periode_id', 'jenis_dataset', 'nama_file',
        'waktu_upload', 'status', 'total_baris', 'baris_valid',
        'baris_ditolak', 'ringkasan_error',
    ];

    protected $casts = [
        'waktu_upload' => 'datetime',
        'total_baris' => 'integer',
        'baris_valid' => 'integer',
        'baris_ditolak' => 'integer',
    ];

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id', 'pengguna_id');
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class, 'periode_id', 'periode_id');
    }
}
