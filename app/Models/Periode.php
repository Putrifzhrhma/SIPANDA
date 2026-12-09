<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Periode extends Model
{
    protected $table = 'periode';
    protected $primaryKey = 'periode_id';

    protected $fillable = [
        'tahun', 'status_periode', 'status_publikasi', 'catatan', 'published_at',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'published_at' => 'datetime',
    ];

    public function produksiPadi(): HasMany
    {
        return $this->hasMany(ProduksiPadi::class, 'periode_id', 'periode_id');
    }

    public function penduduk(): HasMany
    {
        return $this->hasMany(Penduduk::class, 'periode_id', 'periode_id');
    }

    public function konsumsi(): HasOne
    {
        return $this->hasOne(KonsumsiPerkapita::class, 'periode_id', 'periode_id')
            ->where('level_data', 'PROVINSI');
    }

    public function luasSawah(): HasMany
    {
        return $this->hasMany(LuasSawah::class, 'periode_id', 'periode_id');
    }

    public function hasilNeraca(): HasMany
    {
        return $this->hasMany(HasilNeraca::class, 'periode_id', 'periode_id');
    }

    public function scopePublished($query)
    {
        return $query->where('status_publikasi', 'TERBIT')->orderBy('tahun');
    }
}
