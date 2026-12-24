<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $table = 'users';

    /** Tabel users hanya punya kolom created_at */
    public const UPDATED_AT = null;

    protected $fillable = ['nama', 'email', 'no_hp', 'password', 'role', 'status'];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    /** Nama route halaman utama sesuai role */
    public function rumahRoute(): string
    {
        return match ($this->role) {
            'kasir' => 'kasir.dashboard',
            'admin' => 'admin.dashboard',
            'owner' => 'owner.dashboard',
            default => 'katalog',
        };
    }
}
