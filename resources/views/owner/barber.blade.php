@extends('layouts.app')

@section('title', 'Kinerja Barber')

@section('content')

<div class="max-w-6xl mx-auto px-6 py-8">
    @include('partials.periode-owner', ['rute' => 'owner.barber', 'judul' => 'Kinerja Barber', 'ket' => '.'])

    @php $total_barber = $kinerja_barber->sum('total_pendapatan'); @endphp
    <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
        <h2 class="font-serif-title text-lg font-bold text-gray-900 mb-1">Pendapatan per Barber</h2>
        <p class="text-xs text-gray-400 mb-4">Layanan = booking + walk-in tanpa yang dibatalkan. Pendapatan hanya dari transaksi lunas. Kontribusi = porsi dari total pendapatan semua barber.</p>
        <table class="w-full text-left text-xs">
            <thead>
                <tr class="text-gray-400 border-b border-gray-100">
                    <th class="pb-2.5 font-medium">Barber</th>
                    <th class="pb-2.5 text-center font-medium">Layanan</th>
                    <th class="pb-2.5 text-right font-medium">Pendapatan</th>
                    <th class="pb-2.5 pl-6 font-medium w-1/3">Kontribusi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($kinerja_barber as $kb)
                    @php $persen = $total_barber > 0 ? round($kb['total_pendapatan'] / $total_barber * 100, 1) : 0; @endphp
                    <tr>
                        <td class="py-3.5 font-semibold text-gray-900">
                            {{ $kb['nama_barber'] }}
                            @if ($kb['status_kapster'] === 'Nonaktif')<span class="ml-1 px-1.5 py-0.5 rounded bg-gray-200 text-gray-600 text-[10px] font-semibold">Nonaktif</span>@endif
                            @if ($kb['status_kapster'] === 'Libur')<span class="ml-1 px-1.5 py-0.5 rounded bg-yellow-100 text-yellow-700 text-[10px] font-semibold">Libur</span>@endif
                        </td>
                        <td class="py-3.5 text-center text-gray-600">{{ $kb['total_layanan'] }}</td>
                        <td class="py-3.5 text-right font-bold text-gray-900">{{ rupiah($kb['total_pendapatan']) }}</td>
                        <td class="py-3.5 pl-6">
                            <div class="flex items-center gap-3">
                                <div class="flex-1 h-2 rounded-full bg-gray-100 overflow-hidden"><div class="h-full bg-[#1D4E89]" style="width: {{ $persen }}%"></div></div>
                                <span class="w-10 text-right text-gray-500">{{ $persen }}%</span>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-6 text-center text-gray-400">Belum ada barber.</td></tr>
                @endforelse
            </tbody>
            @if ($kinerja_barber->isNotEmpty())
                <tfoot>
                    <tr class="font-bold text-gray-900 border-t border-gray-200">
                        <td class="pt-3.5">Total</td>
                        <td class="pt-3.5 text-center">{{ $kinerja_barber->sum('total_layanan') }}</td>
                        <td class="pt-3.5 text-right">{{ rupiah($total_barber) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>
@endsection
