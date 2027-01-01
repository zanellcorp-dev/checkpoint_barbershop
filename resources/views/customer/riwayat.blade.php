@extends('layouts.app')

@section('content')

<div class="max-w-6xl mx-auto px-6 py-8">
    <div class="text-xs text-gray-400 mb-2">Beranda / Riwayat Booking</div>
    <h1 class="font-serif-title text-3xl font-bold text-gray-900 mb-2">Daftar Booking & Riwayat Kunjungan</h1>
    <p class="text-xs text-gray-500 mb-8">Pantau status antrean dan riwayat potong rambutmu secara real-time.</p>

    @if(request()->has('success'))
        <div class="mb-6 p-4 bg-green-50 border border-green-200 text-xs text-green-700 rounded-lg">Booking kunjunganmu berhasil dikonfirmasi!</div>
    @endif
    @if(session('sukses'))
        <div class="mb-6 p-4 bg-green-50 border border-green-200 text-xs text-green-700 rounded-lg">{{ session('sukses') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-6 p-4 bg-red-50 border border-red-200 text-xs text-red-700 rounded-lg">{{ session('error') }}</div>
    @endif

    <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
        <div id="live-riwayat" class="overflow-x-auto">
            @foreach($riwayat_list as $r)
                @if(\App\Services\PenggantiKapster::terdampak($r))
                <div class="mb-4 p-4 rounded-lg bg-yellow-50 border border-yellow-300 text-xs text-yellow-900" data-banner-id="{{ $r['id'] }}">
                    <div class="font-semibold mb-1">Kapster pilihanmu sedang {{ strtolower($r->kapster->status) }}</div>
                    <p>Booking {{ $r['kode_trx'] }} ({{ $r['nama_layanan'] ?? '-' }}, hari ini jam {{ $r['jam_mulai'] }} WIB) dengan kapster <strong>{{ $r['nama_kapster'] }}</strong> tidak dapat dilayani. Pilih kapster lain untuk melanjutkan booking, atau batalkan booking ini.</p>
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        @if(($pengganti[$r['id']] ?? collect())->isNotEmpty())
                            <form method="POST" action="{{ route('riwayat.ganti-kapster', $r['id']) }}" class="flex flex-wrap items-center gap-2">
                                @csrf
                                <select name="kapster_id" class="px-2 py-1.5 border border-yellow-300 rounded-lg bg-white text-gray-800">
                                    @foreach($pengganti[$r['id']] as $kp)
                                        <option value="{{ $kp->id }}">{{ $kp->nama }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn-primary px-3 py-1.5 rounded-lg font-semibold">Pilih kapster ini</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('riwayat.batalkan', $r['id']) }}" onsubmit="return confirm('Batalkan booking ini?')">
                            @csrf
                            <button type="submit" class="bg-red-50 hover:bg-red-100 text-red-600 px-3 py-1.5 rounded-lg font-semibold transition">Batalkan booking</button>
                        </form>
                    </div>
                    @if(($pengganti[$r['id']] ?? collect())->isEmpty())
                        <p class="mt-2 text-yellow-800">Tidak ada kapster lain yang kosong pada jam ini. Kamu bisa membatalkan booking, lalu booking ulang di jam lain.</p>
                    @endif
                </div>
                @endif
            @endforeach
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
                            <tr data-berhalangan="{{ \App\Services\PenggantiKapster::terdampak($r) ? 1 : 0 }}" data-id="{{ $r['id'] }}" data-kode="{{ $r['kode_trx'] }}" data-status="{{ $r['status_layanan'] }}" data-bayar="{{ $r['status_bayar'] }}">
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
<script src="{{ asset('js/live-poll.js') }}"></script>
<script>
// Status booking diperbarui otomatis tiap 8 detik
livePoll({
    selector: '#live-riwayat',
    interval: 8000,
    beforeSwap: function (lama, baru) {
        const lalu = {};
        lama.querySelectorAll('tr[data-id]').forEach(function (tr) {
            lalu[tr.dataset.id] = { status: tr.dataset.status, bayar: tr.dataset.bayar, berhalangan: tr.dataset.berhalangan };
        });
        baru.querySelectorAll('tr[data-id]').forEach(function (tr) {
            const l = lalu[tr.dataset.id];
            if (!l) { return; }
            if (l.berhalangan === '0' && tr.dataset.berhalangan === '1') {
                liveToast('Kapster pilihanmu berhalangan. Pilih kapster lain atau batalkan booking ' + tr.dataset.kode);
            } else if (l.status !== tr.dataset.status) {
                liveToast('Status ' + tr.dataset.kode + ' kini: ' + tr.dataset.status);
            } else if (l.bayar !== tr.dataset.bayar) {
                liveToast('Pembayaran ' + tr.dataset.kode + ': ' + tr.dataset.bayar);
            }
        });
    }
});
</script>
@endsection
