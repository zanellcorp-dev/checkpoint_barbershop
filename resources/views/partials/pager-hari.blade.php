{{-- Pindah halaman per hari. Variabel: $param (nama query), $hari (daftar tanggal, terbaru dulu), $halaman --}}
@php
    $total = count($hari);
    $url = fn ($n) => request()->fullUrlWithQuery([$param => $n]);
    $awal = max(1, $halaman - 2);
    $akhir = min($total, $halaman + 2);
@endphp
@if ($total > 1)
    <div class="flex flex-wrap items-center justify-between gap-3 mt-4 text-xs">
        <div class="flex items-center gap-1">
            @if ($halaman > 1)
                <a href="{{ $url($halaman - 1) }}" class="px-3 py-1.5 rounded-lg bg-gray-100 hover:bg-gray-200 font-semibold text-gray-700">← Hari lebih baru</a>
            @endif
            @for ($n = $awal; $n <= $akhir; $n++)
                <a href="{{ $url($n) }}" title="{{ tanggal_id($hari[$n - 1]) }}" class="px-3 py-1.5 rounded-lg font-semibold {{ $n === $halaman ? 'bg-[#1D4E89] text-white' : 'bg-gray-100 hover:bg-gray-200 text-gray-700' }}">{{ $n }}</a>
            @endfor
            @if ($halaman < $total)
                <a href="{{ $url($halaman + 1) }}" class="px-3 py-1.5 rounded-lg bg-gray-100 hover:bg-gray-200 font-semibold text-gray-700">Hari sebelumnya →</a>
            @endif
        </div>
        <label class="flex items-center gap-2 text-gray-500">Loncat ke tanggal
            <select onchange="location.href = this.value" class="px-2 py-1.5 border border-gray-200 rounded-lg bg-white text-gray-700">
                @foreach ($hari as $i => $tgl)
                    <option value="{{ $url($i + 1) }}" @selected($i + 1 === $halaman)>{{ tanggal_id($tgl) }}</option>
                @endforeach
            </select>
        </label>
    </div>
    <div class="text-[11px] text-gray-400 mt-2">Halaman {{ $halaman }} dari {{ $total }} (satu halaman = satu hari)</div>
@endif
