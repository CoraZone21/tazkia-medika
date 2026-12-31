<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/** Kelas "Pengguna" pada P4, tabel pengguna pada P6. */
class User extends Authenticatable
{
    protected $table = 'pengguna';
    protected $primaryKey = 'id_pengguna';
    public $timestamps = false;

    protected $authPasswordName = 'password_hash';
    protected $rememberTokenName = '';

    /** Sama dengan nilai bawaan kolom di basis data. */
    protected $attributes = ['aktif' => true];

    protected $fillable = ['nama', 'username', 'password_hash', 'peran', 'aktif'];
    protected $hidden = ['password_hash'];

    protected function casts(): array
    {
        return ['password_hash' => 'hashed', 'aktif' => 'boolean'];
    }
}
