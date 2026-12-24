<?php

namespace App\Http\Controllers;

use App\Models\Layanan;
use App\Models\Produk;
use Illuminate\Http\Request;

class KatalogController extends Controller
{
    public function index(Request $request)
    {
        $kategori = (string) ($request->query('kategori') ?: 'Semua layanan');

        if ($kategori === 'Produk') {
            $layanan_list = collect();
        } elseif ($kategori === 'Semua layanan') {
            $layanan_list = Layanan::aktif()->orderBy('id')->get();
        } else {
            $layanan_list = Layanan::aktif()->where('kategori', $kategori)->orderBy('id')->get();
        }

        // Produk hanya tampilan; pembelian dilakukan di kasir
        $produk_display = Produk::orderBy('id')->get();
        $gambar_default = 'https://images.unsplash.com/photo-1621607512214-68297480165e?auto=format&fit=crop&w=600&q=80';

        return view('customer.katalog', compact('kategori', 'layanan_list', 'produk_display', 'gambar_default'));
    }
}
