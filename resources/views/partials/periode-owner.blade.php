{{-- Kepala halaman owner dengan pemilih periode (7 hari / 30 hari / bulan) dan panah periode sebelumnya/berikutnya.
     Variabel: $rute (nama rute halaman ini), $judul, $ket (keterangan singkat) + variabel periode dari OwnerController. --}}
@php $satuan = $periode === 'bulan' ? 'Bulan' : $periode.' Hari'; @endphp
<div class="flex flex-wrap justify-between items-end gap-4 mb-4">
    <div>
        <div class="text-xs text-gray-400 mb-2">
            <a href="{{ route('owner.dashboard') }}" class="hover:underline">Dashboard Owner</a> / {{ $judul }}
        </div>
        <h1 class="font-serif-title text-3xl font-bold text-gray-900">{{ $judul }}</h1>
        <p class="text-xs text-gray-500 mt-1">
            Periode: <strong>{{ $label_periode }}</strong> ({{ $rentang_label }}){{ $ket ?? '' }}
        </p>
    </div>
    <div class="flex gap-1 bg-white border border-gray-200 rounded-lg p-1 text-xs font-semibold">
        @foreach (['7' => '7 Hari', '30' => '30 Hari', 'bulan' => 'Bulan Ini'] as $kode => $teks)
            <a href="{{ route($rute, ['periode' => $kode]) }}" class="px-3 py-1.5 rounded-md {{ $periode === $kode ? 'bg-[#1D4E89] text-white' : 'text-gray-600 hover:bg-gray-100' }}">{{ $kode === 'bulan' && $periode === 'bulan' && $geser > 0 ? $label_periode : $teks }}</a>
        @endforeach
    </div>
</div>

<div class="flex flex-wrap items-center justify-between gap-3 mb-8 text-xs">
    <div class="flex items-center gap-2">
        @if ($bisa_mundur)
            <a href="{{ route($rute, ['periode' => $periode, 'geser' => $geser + 1]) }}" class="px-3 py-1.5 rounded-lg bg-white border border-gray-200 hover:bg-gray-50 font-semibold text-gray-700">← {{ $satuan }} sebelumnya</a>
        @else
            <span class="px-3 py-1.5 rounded-lg bg-gray-100 text-gray-400 font-semibold cursor-not-allowed" title="Belum ada transaksi sebelum periode ini">← {{ $satuan }} sebelumnya</span>
        @endif
        @if ($bisa_maju)
            <a href="{{ route($rute, ['periode' => $periode, 'geser' => $geser - 1]) }}" class="px-3 py-1.5 rounded-lg bg-white border border-gray-200 hover:bg-gray-50 font-semibold text-gray-700">{{ $satuan }} berikutnya →</a>
        @else
            <span class="px-3 py-1.5 rounded-lg bg-gray-100 text-gray-400 font-semibold cursor-not-allowed">{{ $satuan }} berikutnya →</span>
        @endif
    </div>
    @if ($geser > 0)
        <div class="flex items-center gap-3 text-gray-500">
            <span>Sedang melihat data lampau</span>
            <a href="{{ route($rute, ['periode' => $periode]) }}" class="px-3 py-1.5 rounded-lg bg-[#1D4E89] text-white font-semibold">Kembali ke terbaru</a>
        </div>
    @endif
</div>
