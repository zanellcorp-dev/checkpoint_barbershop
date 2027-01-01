@extends('layouts.app')

@section('title', 'Layanan & Produk')

@section('content')

<div class="max-w-6xl mx-auto px-6 py-8">
    @include('partials.periode-owner', ['rute' => 'owner.layanan', 'judul' => 'Layanan & Produk', 'ket' => '.'])

    <div class="space-y-6">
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

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
            <!-- Komposisi Pendapatan: Layanan vs Produk -->
            <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                <h2 class="font-serif-title text-lg font-bold text-gray-900">Pendapatan Layanan vs Produk</h2>
                <p class="text-xs text-gray-400 mb-4">Porsi pendapatan lunas pada periode ini.</p>
                @if ($pendapatan <= 0)
                    <div class="text-xs text-gray-400 py-6 text-center">Belum ada pendapatan lunas pada periode ini.</div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 items-center">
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
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="{{ asset('js/owner-grafik.js') }}"></script>
<script>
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
