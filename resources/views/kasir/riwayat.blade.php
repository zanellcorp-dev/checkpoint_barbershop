@extends('layouts.app')

@section('content')

<div class="max-w-6xl mx-auto px-6 py-8">
    <div class="flex justify-between items-center mb-6">
        <div>
            <div class="text-xs text-gray-400 mb-1">
                <a href="{{ route('kasir.dashboard') }}" class="hover:underline">Dashboard Kasir</a> / Riwayat Transaksi
            </div>
            <h1 class="font-serif-title text-3xl font-bold text-gray-900">Semua Riwayat Transaksi</h1>
        </div>
        <a href="{{ route('kasir.dashboard') }}" class="px-4 py-2 rounded-lg bg-gray-100 hover:bg-gray-200 text-xs font-semibold text-gray-700">
            ← Kembali ke Dashboard
        </a>
    </div>

    <!-- Tabel Rekapitulasi (satu halaman = satu hari) -->
    <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <h2 class="font-bold text-base text-gray-900">{{ $tgl_trx ? tanggal_id($tgl_trx) : 'Belum ada transaksi' }}</h2>
            @if ($tgl_trx)
                <div class="text-[11px] text-gray-400">{{ $ringkas_trx['jumlah'] }} transaksi • lunas {{ rupiah($ringkas_trx['lunas']) }}</div>
            @endif
        </div>
        <div class="overflow-auto max-h-[640px] border border-gray-100 rounded-lg px-3">
            <table class="w-full text-left text-xs">
                <thead class="sticky top-0 bg-white z-10">
                    <tr class="text-gray-400 border-b border-gray-100">
                        <th class="py-3 font-medium">ID / Kode</th>
                        <th class="py-3 font-medium">Pelanggan</th>
                        <th class="py-3 font-medium">Layanan</th>
                        <th class="py-3 font-medium">Kapster</th>
                        <th class="py-3 font-medium">Waktu</th>
                        <th class="py-3 font-medium">Jumlah</th>
                        <th class="py-3 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @if($semua_transaksi->isEmpty())
                        <tr><td colspan="7" class="py-6 text-center text-gray-400">Belum ada transaksi.</td></tr>
                    @endif
                    @foreach($semua_transaksi as $t)
                        <tr>
                            <td class="py-3.5 font-semibold text-gray-800">{{ $t['kode_trx'] }}</td>
                            <td class="py-3.5 font-medium text-gray-900">
                                {{ $t['nama_pelanggan'] }}
                                <div class="text-[10px] text-gray-400">{{ $t['no_wa'] ?: '-' }}</div>
                            </td>
                            <td class="py-3.5 text-gray-600">
                                {{ $t['nama_layanan'] ?? '-' }}
                                @foreach($produk_per_trx[(int)$t['id']] ?? [] as $pp)
                                    <div class="text-[10px] text-gray-400">+ {{ $pp['nama_produk'] }} ×{{ (int)$pp['qty'] }}</div>
                                @endforeach
                            </td>
                            <td class="py-3.5 text-gray-600">
                                {{ $t['nama_kapster'] ?? '-' }}
                                @if ($t->kapster?->status === 'Nonaktif')<span class="ml-1 px-1.5 py-0.5 rounded bg-gray-200 text-gray-500 text-[10px] font-semibold">nonaktif</span>@endif
                            </td>
                            <td class="py-3.5 text-gray-500">{{ $t['jam_mulai'] }}{{ $t['jam_selesai'] ? '–'.$t['jam_selesai'] : '' }}</td>
                            <td class="py-3.5 font-semibold text-gray-900">{{ rupiah($t['total_bayar']) }}</td>
                            <td class="py-3.5 space-x-1">
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-gray-100 text-gray-700">{{ $t['status_layanan'] }}</span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold {{ $t['status_bayar'] == 'Lunas' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' }}">{{ $t['status_bayar'] }}</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('partials.pager-hari', ['param' => 'hari', 'hari' => $hari_trx, 'halaman' => $hal_trx])
    </div>

    <!-- Riwayat Pembelian Produk -->
    <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm mt-8">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <h2 class="font-bold text-base text-gray-900">Riwayat Pembelian Produk{{ $tgl_produk ? ' • '.tanggal_id($tgl_produk) : '' }}</h2>
            <div class="text-[11px] text-gray-400">{{ $total_item_produk }} item terjual • {{ rupiah($total_nilai_produk) }}</div>
        </div>
        <div class="overflow-auto max-h-[640px] border border-gray-100 rounded-lg px-3">
            <table class="w-full text-left text-xs">
                <thead class="sticky top-0 bg-white z-10">
                    <tr class="text-gray-400 border-b border-gray-100">
                        <th class="py-3 font-medium">Kode Transaksi</th>
                        <th class="py-3 font-medium">Pelanggan</th>
                        <th class="py-3 font-medium">Produk</th>
                        <th class="py-3 font-medium">Jumlah</th>
                        <th class="py-3 font-medium">Harga Satuan</th>
                        <th class="py-3 font-medium">Subtotal</th>
                        <th class="py-3 font-medium">Waktu</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @if($riwayat_produk->isEmpty())
                        <tr>
                            <td colspan="7" class="py-6 text-center text-gray-400">Belum ada pembelian produk.</td>
                        </tr>
                    @endif
                    @foreach($riwayat_produk as $rp)
                        <tr>
                            <td class="py-3.5 font-semibold text-gray-800">{{ $rp['kode_trx'] }}</td>
                            <td class="py-3.5 font-medium text-gray-900">
                                {{ $rp['nama_pelanggan'] }}
                                <div class="text-[10px] text-gray-400">{{ $rp['no_wa'] ?: '-' }}</div>
                            </td>
                            <td class="py-3.5 text-gray-600">{{ $rp['nama_produk'] }}</td>
                            <td class="py-3.5 text-gray-600">{{ (int)$rp['qty'] }}</td>
                            <td class="py-3.5 text-gray-600">{{ rupiah($rp['harga_satuan']) }}</td>
                            <td class="py-3.5 font-semibold text-gray-900">{{ rupiah($rp['subtotal']) }}</td>
                            <td class="py-3.5 text-gray-500">{{ $rp['jam_mulai'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('partials.pager-hari', ['param' => 'hari_produk', 'hari' => $hari_produk, 'halaman' => $hal_produk])
    </div>
</div>
@endsection
