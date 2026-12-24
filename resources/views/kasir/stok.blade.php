@extends('layouts.app')

@section('content')

<div class="max-w-5xl mx-auto px-6 py-8">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <div class="text-xs text-gray-400 mb-1">
                <a href="{{ route('kasir.dashboard') }}" class="hover:underline">Dashboard Kasir</a> / Stok Produk
            </div>
            <h1 class="font-serif-title text-3xl font-bold text-gray-900">Stok Produk</h1>
        </div>
        <a href="{{ route('kasir.dashboard') }}" class="px-4 py-2 rounded-lg bg-gray-100 hover:bg-gray-200 text-xs font-semibold text-gray-700">
            ← Kembali ke Dashboard Kasir
        </a>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm mb-8">
        <h2 class="font-bold text-base text-gray-900 mb-1">Daftar Stok Produk</h2>
        <p class="text-xs text-gray-400 mb-4">Hanya untuk dilihat. Perubahan harga/stok dilakukan oleh Admin.</p>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="text-gray-400 border-b border-gray-100">
                        <th class="pb-3 font-medium">Produk</th>
                        <th class="pb-3 font-medium">Harga</th>
                        <th class="pb-3 font-medium">Stok</th>
                                            </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($produk_list as $p)
                        <tr>
                            <td class="py-3 font-semibold text-gray-900">{{ $p['nama'] }}</td>
                            <td class="py-3 text-gray-700">{{ rupiah($p['harga']) }}</td>
                            <td class="py-3">
                                @if((int)$p['stok'] > 0)
                                    <span class="text-gray-700">{{ (int)$p['stok'] }}</span>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-red-50 text-red-600 font-semibold">Habis</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
