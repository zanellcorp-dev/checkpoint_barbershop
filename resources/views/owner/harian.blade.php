@extends('layouts.app')

@section('title', 'Laporan Harian')

@section('content')

<div class="max-w-6xl mx-auto px-6 py-8">
    @include('partials.periode-owner', ['rute' => 'owner.harian', 'judul' => 'Laporan Harian', 'ket' => ', dibandingkan dengan '.$ket_pembanding.'.'])

    <!-- Grafik Pendapatan Harian -->
    <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm mb-8">
        <h2 class="font-serif-title text-lg font-bold text-gray-900">Pendapatan Harian</h2>
        <p class="text-xs text-gray-400 mb-4">Batang biru: periode ini ({{ $rentang_label }}). Garis putus-putus: hari yang sama pada periode pembanding. Vertikal: pendapatan lunas per hari (Rp), horizontal: tanggal (dd/mm).</p>
        <div class="relative h-72"><canvas id="grafikPendapatan"></canvas></div>
        <div class="text-[11px] text-gray-400 mt-4">
            {{ $puncak ? 'Puncak pendapatan pada '.$puncak['hari'].', '.date('d M', strtotime($puncak['tgl'])).' ('.rupiah($puncak['nilai']).').' : 'Belum ada pendapatan lunas pada periode ini.' }}
        </div>
    </div>

    <!-- Tabel per hari -->
    <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <div>
                <h2 class="font-serif-title text-lg font-bold text-gray-900">Rincian per Hari</h2>
                <p class="text-xs text-gray-400">Hanya transaksi lunas. Pendapatan layanan = total dikurangi produk tambahan. Hari terbaru di atas.</p>
            </div>
            <div class="text-[11px] text-gray-400">{{ $total_rincian['jumlah'] }} transaksi • {{ rupiah($total_rincian['total']) }}</div>
        </div>
        <div class="overflow-auto max-h-[560px] border border-gray-100 rounded-lg px-3">
            <table class="w-full text-left text-xs">
                <thead class="sticky top-0 bg-white z-10">
                    <tr class="text-gray-400 border-b border-gray-100">
                        <th class="py-3 font-medium">Tanggal</th>
                        <th class="py-3 text-center font-medium">Transaksi</th>
                        <th class="py-3 text-right font-medium">Layanan</th>
                        <th class="py-3 text-right font-medium">Produk</th>
                        <th class="py-3 text-right font-medium">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($rincian_harian as $r)
                        <tr class="{{ $r['total'] === 0 ? 'text-gray-300' : '' }}">
                            <td class="py-3 font-semibold {{ $r['total'] === 0 ? '' : 'text-gray-900' }}">{{ tanggal_id($r['tanggal']) }}</td>
                            <td class="py-3 text-center {{ $r['total'] === 0 ? '' : 'text-gray-600' }}">{{ $r['jumlah'] }}</td>
                            <td class="py-3 text-right {{ $r['total'] === 0 ? '' : 'text-gray-600' }}">{{ rupiah($r['layanan']) }}</td>
                            <td class="py-3 text-right {{ $r['total'] === 0 ? '' : 'text-gray-600' }}">{{ rupiah($r['produk']) }}</td>
                            <td class="py-3 text-right font-bold {{ $r['total'] === 0 ? '' : 'text-gray-900' }}">{{ rupiah($r['total']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="sticky bottom-0 bg-[#EDF2F7]">
                    <tr class="font-bold text-gray-900">
                        <td class="py-3 pl-2">Total periode</td>
                        <td class="py-3 text-center">{{ $total_rincian['jumlah'] }}</td>
                        <td class="py-3 text-right">{{ rupiah($total_rincian['layanan']) }}</td>
                        <td class="py-3 text-right">{{ rupiah($total_rincian['produk']) }}</td>
                        <td class="py-3 pr-2 text-right">{{ rupiah($total_rincian['total']) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="{{ asset('js/owner-grafik.js') }}"></script>
<script>
    const tglLalu = @json($grafik_labels_sebelumnya);
    new Chart(document.getElementById('grafikPendapatan'), {
        type: 'bar',
        data: {
            labels: @json($grafik_labels),
            datasets: [
                {label: 'Periode ini', data: @json($grafik_nilai), backgroundColor: '#1D4E89', borderRadius: 4, order: 2},
                {label: 'Periode pembanding', type: 'line', data: @json($grafik_nilai_sebelumnya), borderColor: '#94A3B8', borderDash: [6, 4], borderWidth: 2, pointRadius: 2, pointBackgroundColor: '#94A3B8', backgroundColor: '#94A3B8', tension: 0.2, spanGaps: false, order: 1}
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: {
                legend: {display: true, position: 'bottom', labels: {boxWidth: 12, font: {size: 11}}},
                tooltip: {callbacks: {label: c => c.datasetIndex === 1
                    ? 'Pembanding (' + tglLalu[c.dataIndex] + '): ' + rp(c.parsed.y)
                    : 'Periode ini: ' + rp(c.parsed.y)}}
            },
            scales: {
                y: {beginAtZero: true, title: {display: true, text: 'Pendapatan (Rp)'}, ticks: {callback: v => 'Rp' + singkat(v)}},
                x: {title: {display: true, text: 'Tanggal'}, ticks: {autoSkip: true, maxTicksLimit: 12}}
            }
        }
    });
</script>
@endsection
