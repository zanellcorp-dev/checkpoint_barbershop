<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransaksiProduk extends Model
{
    protected $table = 'transaksi_produk';
    public $timestamps = false;

    protected $fillable = ['transaksi_id', 'produk_id', 'nama_produk', 'qty', 'harga_satuan', 'subtotal'];
}
