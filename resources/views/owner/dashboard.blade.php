@extends('layouts.app')

@section('content')

<div class="max-w-6xl mx-auto px-6 py-8">
    <div class="flex flex-wrap justify-between items-end gap-4 mb-8">
        <div>
            <div class="text-xs text-gray-400 mb-2">Dashboard / Laporan Keseluruhan</div>
            <h1 class="font-serif-title text-3xl font-bold text-gray-900">Dashboard Owner</h1>
            <p class="text-xs text-gray-500 mt-1">Periode: <strong>{{ $label_periode }}</strong>, dibandingkan dengan periode sebelumnya yang sama panjang.</p>
        </div>
        <div class="flex gap-1 bg-white border border-gray-200 rounded-lg p-1 text-xs font-semibold">
            @foreach (['7' => '7 Hari', '30' => '30 Hari', 'bulan' => 'Bulan Ini'] as $kode => $teks)
                <a href="{{ route('owner.dashboard', ['periode' => $kode]) }}" class="px-3 py-1.5 rounded-md {{ $periode === $kode ? 'bg-[#1D4E89] text-white' : 'text-gray-600 hover:bg-gray-100' }}">{{ $teks }}</a>
            @endforeach
        </div>
    </div>

    <!-- Kartu Ringkasan -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <div class="text-xs text-gray-500 mb-2">Pendapatan (Lunas)</div>
            <div class="text-2xl font-bold text-gray-900 mb-1">{{ rupiah($pendapatan) }}</div>
            @if ($selisih === null)
                <div class="text-[11px] text-gray-400 font-medium">Belum ada pembanding pada periode sebelumnya</div>
            @else
                <div class="text-[11px] font-medium {{ $selisih >= 0 ? 'text-green-600' : 'text-red-600' }}">
                    {{ $selisih >= 0 ? '▲' : '▼' }} {{ abs($selisih) }}% dibanding periode sebelumnya ({{ rupiah($pendapatan_sebelumnya) }})
                </div>
            @endif
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <div class="text-xs text-gray-500 mb-2">Aktivitas Layanan</div>
            <div class="text-2xl font-bold text-gray-900 mb-1">{{ $aktivitas_layanan }}</div>
            <div class="text-[11px] text-gray-400 font-medium">Booking + Walk-in (tanpa yang dibatalkan)</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <div class="text-xs text-gray-500 mb-2">Rata-rata Pendapatan per Hari</div>
            <div class="text-2xl font-bold text-gray-900 mb-1">{{ rupiah($rata_harian) }}</div>
            <div class="text-[11px] text-gray-400 font-medium">Total periode dibagi jumlah hari</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
        <div class="lg:col-span-2 space-y-6">
            <!-- Grafik Pendapatan Harian -->
            <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                <h2 class="font-serif-title text-lg font-bold text-gray-900">Pendapatan Harian</h2>
                <p class="text-xs text-gray-400 mb-4">Sumbu vertikal: pendapatan lunas per hari (Rp). Sumbu horizontal: tanggal (dd/mm).</p>
                <div class="relative h-72"><canvas id="grafikPendapatan"></canvas></div>
                <div class="text-[11px] text-gray-400 mt-4">
                    {{ $puncak ? 'Puncak pendapatan pada ' . $puncak['hari'] . ', ' . date('d M', strtotime($puncak['tgl'])) . ' (' . rupiah($puncak['nilai']) . ').' : 'Belum ada pendapatan lunas pada periode ini.' }}
                </div>
            </div>

            <!-- Layanan Terlaris -->
            <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                <h2 class="font-serif-title text-lg font-bold text-gray-900">Layanan Terlaris</h2>
                <p class="text-xs text-gray-400 mb-4">Persentase dihitung dari jumlah penjualan layanan pada periode ini.</p>
                @if ($layanan_terlaris->isEmpty())
                    <div class="text-xs text-gray-400 py-6 text-center">Belum ada penjualan layanan pada periode ini.</div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-center">
                        <div class="relative h-60"><canvas id="grafikLayanan"></canvas></div>
                        <div class="space-y-1 text-xs">
                            @foreach ($layanan_terlaris as $i => $lt)
                                <div class="flex justify-between items-center py-2 border-b border-gray-50 gap-3">
                                    <span class="font-semibold text-gray-800 flex items-center gap-2">
                                        <span class="w-2.5 h-2.5 rounded-full shrink-0 warna-{{ $i }}"></span> {{ $lt['nama_layanan'] }}
                                    </span>
                                    <span class="text-gray-500 text-right">{{ $lt['persen'] }}% • {{ $lt['total_penjualan'] }}x<br><strong class="text-gray-900">{{ rupiah($lt['total_pendapatan']) }}</strong></span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <!-- Komposisi Pendapatan: Layanan vs Produk -->
            <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                <h2 class="font-serif-title text-lg font-bold text-gray-900">Pendapatan Layanan vs Produk</h2>
                <p class="text-xs text-gray-400 mb-4">Porsi pendapatan lunas pada periode ini.</p>
                @if ($pendapatan <= 0)
                    <div class="text-xs text-gray-400 py-6 text-center">Belum ada pendapatan lunas pada periode ini.</div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-center">
                        <div class="relative h-52"><canvas id="grafikKomposisi"></canvas></div>
                        <div class="space-y-3 text-xs">
                            <div class="flex justify-between items-center py-2 border-b border-gray-50">
                                <span class="font-semibold text-gray-800 flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full bg-[#1D4E89]"></span> Layanan</span>
                                <span class="text-gray-500 text-right">{{ round(100 - $persen_produk, 1) }}%<br><strong class="text-gray-900">{{ rupiah($pendapatan_layanan) }}</strong></span>
                            </div>
                            <div class="flex justify-between items-center py-2 border-b border-gray-50">
                                <span class="font-semibold text-gray-800 flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full bg-[#F59E0B]"></span> Produk</span>
                                <span class="text-gray-500 text-right">{{ $persen_produk }}%<br><strong class="text-gray-900">{{ rupiah($pendapatan_produk) }}</strong></span>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Produk Terlaris -->
            <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                <h2 class="font-serif-title text-lg font-bold text-gray-900">Produk Terlaris</h2>
                <p class="text-xs text-gray-400 mb-4">Urut berdasarkan jumlah terjual pada periode ini (5 teratas).</p>
                @if ($produk_terlaris->isEmpty())
                    <div class="text-xs text-gray-400 py-6 text-center">Belum ada produk terjual pada periode ini.</div>
                @else
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="text-gray-400 border-b border-gray-100">
                                <th class="pb-2.5 font-medium">Produk</th>
                                <th class="pb-2.5 text-center font-medium">Terjual</th>
                                <th class="pb-2.5 text-right font-medium">Pendapatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($produk_terlaris as $pt)
                                <tr>
                                    <td class="py-3 font-semibold text-gray-900">{{ $pt['nama_produk'] }}</td>
                                    <td class="py-3 text-center text-gray-600">{{ (int) $pt['total_qty'] }}</td>
                                    <td class="py-3 text-right font-bold text-gray-900">{{ rupiah($pt['total_pendapatan']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>

        <!-- Kinerja Barber -->
        <div class="space-y-6">
            <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                <h2 class="font-serif-title text-lg font-bold text-gray-900 mb-4">Kinerja Barber</h2>
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="text-gray-400 border-b border-gray-100">
                            <th class="pb-2.5 font-medium">Barber</th>
                            <th class="pb-2.5 text-center font-medium">Layanan</th>
                            <th class="pb-2.5 text-right font-medium">Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($kinerja_barber as $kb)
                            <tr>
                                <td class="py-3 font-semibold text-gray-900">
                                    {{ $kb['nama_barber'] }}
                                    @if ($kb['status_kapster'] === 'Nonaktif')<span class="ml-1 px-1.5 py-0.5 rounded bg-gray-200 text-gray-600 text-[10px] font-semibold">Nonaktif</span>@endif
                                </td>
                                <td class="py-3 text-center text-gray-600">{{ $kb['total_layanan'] }}</td>
                                <td class="py-3 text-right font-bold text-gray-900">{{ rupiah($kb['total_pendapatan']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Stok Menipis -->
            <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                <h2 class="font-serif-title text-lg font-bold text-gray-900">Stok Menipis</h2>
                <p class="text-xs text-gray-400 mb-4">Produk dengan stok {{ $batas_stok }} atau kurang (kondisi saat ini).</p>
                @forelse ($stok_menipis as $sm)
                    <div class="flex justify-between items-center py-2.5 border-b border-gray-50 text-xs">
                        <span class="font-semibold text-gray-800">{{ $sm['nama'] }}</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold {{ (int) $sm['stok'] === 0 ? 'bg-red-100 text-red-700' : 'bg-yellow-100 text-yellow-700' }}">{{ (int) $sm['stok'] === 0 ? 'Habis' : 'Sisa '.$sm['stok'] }}</span>
                    </div>
                @empty
                    <div class="text-xs text-gray-400 py-4 text-center">Semua stok produk aman.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    const WARNA = ['#1D4E89', '#E11D48', '#F59E0B', '#10B981', '#8B5CF6', '#64748B'];
    document.querySelectorAll('[class*="warna-"]').forEach(el => {
        const n = parseInt(el.className.match(/warna-(\d+)/)[1], 10);
        el.style.backgroundColor = WARNA[n % WARNA.length];
    });
    const rp = v => 'Rp' + Number(v).toLocaleString('id-ID');
    const singkat = v => v >= 1e6 ? (v / 1e6).toLocaleString('id-ID', {maximumFractionDigits: 1}) + ' jt' : (v >= 1e3 ? (v / 1e3).toLocaleString('id-ID') + ' rb' : v);

    new Chart(document.getElementById('grafikPendapatan'), {
        type: 'bar',
        data: {
            labels: @json($grafik_labels),
            datasets: [{label: 'Pendapatan', data: @json($grafik_nilai), backgroundColor: '#1D4E89', borderRadius: 4}]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: {legend: {display: false}, tooltip: {callbacks: {label: c => rp(c.parsed.y)}}},
            scales: {
                y: {beginAtZero: true, title: {display: true, text: 'Pendapatan (Rp)'}, ticks: {callback: v => 'Rp' + singkat(v)}},
                x: {title: {display: true, text: 'Tanggal'}, ticks: {autoSkip: true, maxTicksLimit: 12}}
            }
        }
    });

    @if ($pendapatan > 0)
    new Chart(document.getElementById('grafikKomposisi'), {
        type: 'doughnut',
        data: {
            labels: ['Layanan', 'Produk'],
            datasets: [{data: [{{ $pendapatan_layanan }}, {{ $pendapatan_produk }}], backgroundColor: ['#1D4E89', '#F59E0B']}]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: {legend: {display: false}, tooltip: {callbacks: {label: c => c.label + ': ' + rp(c.parsed)}}}
        }
    });
    @endif

    @if ($layanan_terlaris->isNotEmpty())
    const dataLayanan = @json($layanan_terlaris->pluck('total_penjualan'));
    const totalLayanan = dataLayanan.reduce((a, b) => a + b, 0);
    new Chart(document.getElementById('grafikLayanan'), {
        type: 'pie',
        data: {
            labels: @json($layanan_terlaris->pluck('nama_layanan')),
            datasets: [{data: dataLayanan, backgroundColor: dataLayanan.map((_, i) => WARNA[i % WARNA.length])}]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: {
                legend: {display: false},
                tooltip: {callbacks: {label: c => c.label + ': ' + c.parsed + 'x (' + (c.parsed / totalLayanan * 100).toFixed(1) + '%)'}}
            }
        }
    });
    @endif
</script>
@endsection
