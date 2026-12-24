<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kapster extends Model
{
    protected $table = 'kapster';
    protected $keyType = 'string';
    public $incrementing = false;
    public $timestamps = false;

    public const STATUS = ['Aktif', 'Libur', 'Nonaktif'];

    protected $fillable = ['id', 'nama', 'spesialisasi', 'status'];

    public function scopeAktif($query)
    {
        return $query->where('status', 'Aktif');
    }
}
