@extends('layouts.app')

@section('title', 'Stok Produk')

@section('content')

<div class="max-w-6xl mx-auto px-6 py-8">
    <div class="mb-8">
        <div class="text-xs text-gray-400 mb-2">
            <a href="{{ route('owner.dashboard') }}" class="hover:underline">Dashboard Owner</a> / Stok Produk
        </div>
        <h1 class="font-serif-title text-3xl font-bold text-gray-900">Stok Produk</h1>
        <p class="text-xs text-gray-500 mt-1">Kondisi saat ini, tidak terpengaruh periode. Menipis = stok {{ $batas_stok }} atau kurang.</p>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-6 mb-8">
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <div class="text-xs text-gray-500 mb-2">Jumlah Produk</div>
            <div class="text-2xl font-bold text-gray-900">{{ $jumlah_produk }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <div class="text-xs text-gray-500 mb-2">Menipis</div>
            <div class="text-2xl font-bold text-yellow-700">{{ $jumlah_menipis }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <div class="text-xs text-gray-500 mb-2">Habis</div>
            <div class="text-2xl font-bold text-red-700">{{ $jumlah_habis }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <div class="text-xs text-gray-500 mb-2">Nilai Total Stok</div>
            <div class="text-2xl font-bold text-gray-900">{{ rupiah($nilai_stok) }}</div>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
        <h2 class="font-serif-title text-lg font-bold text-gray-900 mb-1">Daftar Stok</h2>
        <p class="text-xs text-gray-400 mb-4">Diurutkan dari stok paling sedikit.</p>
        <div class="overflow-auto max-h-[640px] border border-gray-100 rounded-lg px-3">
            <table class="w-full text-left text-xs">
                <thead class="sticky top-0 bg-white z-10">
                    <tr class="text-gray-400 border-b border-gray-100">
                        <th class="py-3 font-medium">Produk</th>
                        <th class="py-3 text-right font-medium">Harga</th>
                        <th class="py-3 text-center font-medium">Stok</th>
                        <th class="py-3 text-right font-medium">Nilai Stok</th>
                        <th class="py-3 text-right font-medium">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($stok_produk as $sp)
                        @php
                            $stok = (int) $sp['stok'];
                            $kelas = $stok === 0 ? 'bg-red-100 text-red-700' : ($stok <= $batas_stok ? 'bg-yellow-100 text-yellow-700' : 'bg-green-100 text-green-700');
                            $teks = $stok === 0 ? 'Habis' : ($stok <= $batas_stok ? 'Menipis' : 'Aman');
                        @endphp
                        <tr>
                            <td class="py-3.5 font-semibold text-gray-900">{{ $sp['nama'] }}</td>
                            <td class="py-3.5 text-right text-gray-600">{{ rupiah($sp['harga']) }}</td>
                            <td class="py-3.5 text-center font-bold text-gray-900">{{ $stok }} pcs</td>
                            <td class="py-3.5 text-right text-gray-600">{{ rupiah((int) $sp['harga'] * $stok) }}</td>
                            <td class="py-3.5 text-right"><span class="inline-block px-2 py-0.5 rounded text-[10px] font-semibold {{ $kelas }}">{{ $teks }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-gray-400">Belum ada produk.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
