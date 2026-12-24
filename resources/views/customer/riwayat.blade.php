@extends('layouts.app')

@section('content')

<div class="max-w-6xl mx-auto px-6 py-8">
    <div class="text-xs text-gray-400 mb-2">Beranda / Riwayat Booking</div>
    <h1 class="font-serif-title text-3xl font-bold text-gray-900 mb-2">Daftar Booking & Riwayat Kunjungan</h1>
    <p class="text-xs text-gray-500 mb-8">Pantau status antrean dan riwayat potong rambutmu secara real-time.</p>

    @if(request()->has('success'))
        <div class="mb-6 p-4 bg-green-50 border border-green-200 text-xs text-green-700 rounded-lg">Booking kunjunganmu berhasil dikonfirmasi!</div>
    @endif

    <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="text-gray-400 border-b border-gray-100">
                        <th class="pb-3 font-medium">Kode TRX</th>
                        <th class="pb-3 font-medium">Pelanggan</th>
                        <th class="pb-3 font-medium">Layanan</th>
                        <th class="pb-3 font-medium">Kapster</th>
                        <th class="pb-3 font-medium">Jadwal</th>
                        <th class="pb-3 font-medium">Total</th>
                        <th class="pb-3 font-medium">Status Layanan</th>
                        <th class="pb-3 font-medium">Pembayaran</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @if($riwayat_list->isEmpty())
                        <tr>
                            <td colspan="8" class="py-6 text-center text-gray-400">Belum ada riwayat booking.</td>
                        </tr>
                    @else
                        @foreach($riwayat_list as $r)
                        @php $nama_layanan_tampil = $r['nama_layanan'] ?? '-'; @endphp
                            <tr>
                                <td class="py-4 font-semibold text-gray-800">{{ $r['kode_trx'] }}</td>
                                <td class="py-4 font-medium text-gray-900">{{ $r['nama_pelanggan'] }}</td>
                                <td class="py-4 text-gray-600">
                                    {{ $nama_layanan_tampil }}
                                    @foreach($produk_per_trx[(int)$r['id']] ?? [] as $pp)
                                        <div class="text-[10px] text-gray-400">+ {{ $pp['nama_produk'] }} ×{{ (int)$pp['qty'] }}</div>
                                    @endforeach
                                </td>
                                <td class="py-4 text-gray-600">{{ $r['nama_kapster'] ?? 'Siapapun' }}</td>
                                <td class="py-4 text-gray-500">{{ date('d M Y', strtotime($r['tanggal'])) }} • {{ $r['jam_mulai'] }}</td>
                                <td class="py-4 font-bold text-gray-900">{{ rupiah($r['total_bayar']) }}</td>
                                <td class="py-4">
                                    <span class="px-2.5 py-1 rounded text-[11px] font-semibold 
                                        {{ $r['status_layanan'] == 'Selesai' ? 'bg-green-100 text-green-700' : ($r['status_layanan'] == 'Sedang Dilayani' ? 'bg-blue-100 text-blue-700' : ($r['status_layanan'] == 'Dibatalkan' ? 'bg-gray-100 text-gray-600' : 'bg-yellow-100 text-yellow-700')) }}">
                                        {{ $r['status_layanan'] }}
                                    </span>
                                </td>
                                <td class="py-4">
                                    <span class="px-2.5 py-1 rounded text-[11px] font-semibold {{ $r['status_bayar'] == 'Lunas' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' }}">
                                        {{ $r['status_bayar'] }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    @endif
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
