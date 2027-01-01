@extends('layouts.app')

@section('title', 'Ringkasan Owner')

@section('content')

<div class="max-w-6xl mx-auto px-6 py-8">
    @include('partials.periode-owner', ['rute' => 'owner.dashboard', 'judul' => 'Ringkasan', 'ket' => ', dibandingkan dengan '.$ket_pembanding.'.'])

    <!-- Kartu Ringkasan -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <div class="text-xs text-gray-500 mb-2">Pendapatan (Lunas)</div>
            <div class="text-2xl font-bold text-gray-900 mb-1">{{ rupiah($pendapatan) }}</div>
            @if ($selisih === null)
                <div class="text-[11px] text-gray-400 font-medium">Belum ada data pada periode pembanding</div>
            @else
                <div class="text-[11px] font-medium {{ $selisih >= 0 ? 'text-green-600' : 'text-red-600' }}">
                    {{ $selisih >= 0 ? '▲' : '▼' }} {{ abs($selisih) }}% dibanding {{ $ket_pembanding }} ({{ rupiah($pendapatan_sebelumnya) }})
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

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <!-- Grafik kecil -->
        <div class="lg:col-span-2 bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <div class="flex justify-between items-start gap-3 mb-4">
                <div>
                    <h2 class="font-serif-title text-lg font-bold text-gray-900">Pendapatan Harian</h2>
                    <p class="text-xs text-gray-400">
                        {{ $puncak ? 'Puncak pada '.$puncak['hari'].', '.date('d M', strtotime($puncak['tgl'])).' ('.rupiah($puncak['nilai']).').' : 'Belum ada pendapatan lunas pada periode ini.' }}
                    </p>
                </div>
                <a href="{{ route('owner.harian', ['periode' => $periode, 'geser' => $geser]) }}" class="text-xs font-semibold text-[#1D4E89] hover:underline shrink-0">Lihat laporan harian →</a>
            </div>
            <div class="relative h-56"><canvas id="grafikPendapatan"></canvas></div>
        </div>

        <!-- Perhatian stok -->
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <h2 class="font-serif-title text-lg font-bold text-gray-900">Stok Produk</h2>
            <p class="text-xs text-gray-400 mb-4">Kondisi saat ini. Menipis = stok {{ $batas_stok }} atau kurang.</p>
            <div class="grid grid-cols-3 gap-2 text-center mb-4">
                <div class="rounded-lg bg-[#F8FAFC] py-2.5">
                    <div class="text-base font-bold text-gray-900">{{ $jumlah_produk }}</div>
                    <div class="text-[10px] text-gray-400">Produk</div>
                </div>
                <div class="rounded-lg bg-yellow-50 py-2.5">
                    <div class="text-base font-bold text-yellow-700">{{ $jumlah_menipis }}</div>
                    <div class="text-[10px] text-yellow-700/70">Menipis</div>
                </div>
                <div class="rounded-lg bg-red-50 py-2.5">
                    <div class="text-base font-bold text-red-700">{{ $jumlah_habis }}</div>
                    <div class="text-[10px] text-red-700/70">Habis</div>
                </div>
            </div>
            @if ($jumlah_habis + $jumlah_menipis > 0)
                <div class="text-xs text-yellow-800 bg-yellow-50 border border-yellow-200 rounded-lg px-3 py-2 mb-3">
                    {{ $jumlah_habis + $jumlah_menipis }} produk perlu diisi ulang.
                </div>
            @else
                <div class="text-xs text-green-700 bg-green-50 border border-green-200 rounded-lg px-3 py-2 mb-3">Semua stok produk aman.</div>
            @endif
            <a href="{{ route('owner.stok') }}" class="text-xs font-semibold text-[#1D4E89] hover:underline">Lihat semua stok →</a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="{{ asset('js/owner-grafik.js') }}"></script>
<script>
    new Chart(document.getElementById('grafikPendapatan'), {
        type: 'bar',
        data: {
            labels: @json($grafik_labels),
            datasets: [{label: 'Pendapatan', data: @json($grafik_nilai), backgroundColor: '#1D4E89', borderRadius: 4}]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: {legend: {display: false}, tooltip: {callbacks: {label: c => 'Pendapatan: ' + rp(c.parsed.y)}}},
            scales: {
                y: {beginAtZero: true, ticks: {callback: v => 'Rp' + singkat(v)}},
                x: {ticks: {autoSkip: true, maxTicksLimit: 10}}
            }
        }
    });
</script>
@endsection
