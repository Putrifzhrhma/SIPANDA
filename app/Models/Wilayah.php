<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wilayah extends Model
{
    protected $table = 'wilayah';
    protected $primaryKey = 'wilayah_id';

    protected $fillable = [
        'kode_wilayah', 'nama_wilayah', 'geom_json',
        'point_on_surface_lng', 'point_on_surface_lat', 'luas_km2', 'status_aktif',
    ];

    protected $casts = [
        'point_on_surface_lng' => 'float',
        'point_on_surface_lat' => 'float',
        'luas_km2' => 'float',
        'status_aktif' => 'boolean',
    ];

    public function produksiPadi(): HasMany
    {
        return $this->hasMany(ProduksiPadi::class, 'wilayah_id', 'wilayah_id');
    }

    public function penduduk(): HasMany
    {
        return $this->hasMany(Penduduk::class, 'wilayah_id', 'wilayah_id');
    }

    public function luasSawah(): HasMany
    {
        return $this->hasMany(LuasSawah::class, 'wilayah_id', 'wilayah_id');
    }

    public function hasilNeraca(): HasMany
    {
        return $this->hasMany(HasilNeraca::class, 'wilayah_id', 'wilayah_id');
    }

    public function fasilitas(): HasMany
    {
        return $this->hasMany(Fasilitas::class, 'wilayah_id', 'wilayah_id');
    }

    public function hasilAksesibilitas(): HasMany
    {
        return $this->hasMany(HasilAksesibilitas::class, 'wilayah_id', 'wilayah_id');
    }

    public function decodedGeometry(): ?array
    {
        return json_decode($this->geom_json, true);
    }
}
