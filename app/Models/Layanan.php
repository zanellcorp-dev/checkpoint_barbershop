<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Layanan extends Model
{
    protected $table = 'layanan';
    protected $keyType = 'string';
    public $incrementing = false;
    public $timestamps = false;

    public const STATUS = ['Aktif', 'Nonaktif'];

    protected $fillable = ['id', 'nama', 'kategori', 'badge', 'durasi', 'deskripsi', 'harga', 'gambar', 'status'];

    public function scopeAktif($query)
    {
        return $query->where('status', 'Aktif');
    }
}
