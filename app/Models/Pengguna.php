<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Pengguna extends Authenticatable
{
    protected $table = 'pengguna';
    protected $primaryKey = 'pengguna_id';

    protected $fillable = [
        'username', 'nama_tampilan', 'password_hash', 'role',
        'izin_data', 'izin_metode', 'status_aktif',
    ];

    protected $hidden = [
        'password_hash', 'remember_token',
    ];

    protected $casts = [
        'izin_data' => 'boolean',
        'izin_metode' => 'boolean',
        'status_aktif' => 'boolean',
    ];

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function canManageData(): bool
    {
        return $this->status_aktif && ($this->izin_data || in_array($this->role, ['admin', 'admin_data'], true));
    }

    public function canManageMethods(): bool
    {
        return $this->status_aktif && ($this->izin_metode || in_array($this->role, ['admin', 'admin_metode'], true));
    }
}
