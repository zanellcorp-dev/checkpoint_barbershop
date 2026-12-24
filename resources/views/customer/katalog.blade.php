@extends('layouts.app')

@section('content')

<!-- Hero Banner Gelap -->
<section class="bg-[#0F172A] text-white py-12">
    <div class="max-w-6xl mx-auto px-6 flex flex-col md:flex-row items-center justify-between gap-8">
        <div>
            <div class="text-[11px] tracking-widest uppercase text-gray-400 mb-2">GAYA KLASIK. KARAKTER ASLI.</div>
            <h1 class="font-serif-title text-4xl font-bold mb-3">Saatnya tampil lebih percaya diri.</h1>
            <p class="text-sm text-gray-300 mb-4">Pilih perawatan favoritmu, tentukan jadwal, dan biarkan kami merapikannya.</p>
            <span class="inline-block bg-white/10 text-gray-300 text-xs px-3 py-1.5 rounded">SUBANG • SETIAP HARI 09.00-21.00</span>
        </div>
        <img src="https://images.unsplash.com/photo-1585747860715-2ba37e788b70?auto=format&fit=crop&w=600&q=80" class="rounded-xl w-72 h-44 object-cover shadow-lg border border-gray-700">
    </div>
</section>

<!-- Konten Katalog -->
<div class="max-w-6xl mx-auto px-6 py-10">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-8">
        <h2 class="font-serif-title text-2xl font-bold text-gray-900">Temukan perawatanmu</h2>
        <div class="flex gap-2 text-xs">
            <a href="?kategori=Semua layanan" class="px-4 py-2 rounded-lg font-semibold transition {{ $kategori == 'Semua layanan' ? 'bg-[#1D4E89] text-white' : 'bg-white border text-gray-700' }}">Semua layanan</a>
            <a href="?kategori=Potong rambut" class="px-4 py-2 rounded-lg font-semibold transition {{ $kategori == 'Potong rambut' ? 'bg-[#1D4E89] text-white' : 'bg-white border text-gray-700' }}">Potong rambut</a>
            <a href="?kategori=Paket grooming" class="px-4 py-2 rounded-lg font-semibold transition {{ $kategori == 'Paket grooming' ? 'bg-[#1D4E89] text-white' : 'bg-white border text-gray-700' }}">Paket grooming</a>
            <a href="?kategori=Produk" class="px-4 py-2 rounded-lg font-semibold transition {{ $kategori == 'Produk' ? 'bg-[#1D4E89] text-white' : 'bg-white border text-gray-700' }}">Produk</a>
        </div>
    </div>

    @if($kategori !== 'Produk')
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @foreach($layanan_list as $idx => $l)
        @php
            $judul_tampil = $l['nama'];
            $target_booking = route('booking', ['layanan' => $l['id']], false);
            $href_cta = $is_logged_in ? $target_booking : route('login', ['redirect' => $target_booking]);
        @endphp
            <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm flex flex-col justify-between">
                <div>
                    <div class="relative h-48 bg-gray-100">
                        <img src="{{ gambar_url($l['gambar']) }}" class="w-full h-full object-cover">
                    </div>
                        <div class="p-6">
                        <h3 class="font-serif-title text-lg font-bold text-gray-900 mb-1">{{ $judul_tampil }}</h3>
                        <p class="text-xs text-gray-600 leading-relaxed mb-4">{{ $l['deskripsi'] }}</p>
                    </div>

                </div>
                <div class="p-6 pt-0 flex items-center justify-between border-t border-gray-100 mt-4">
                    <span class="font-bold text-base text-gray-900">{{ rupiah($l['harga']) }}</span>
                    <a href="{{ $href_cta }}" class="btn-primary text-xs font-semibold px-4 py-2.5 rounded-lg">
                        Booking sekarang
                    </a>
                </div>
            </div>
        @endforeach
    </div>
    @endif

    <!-- Produk (Display Only - Tanpa Pembelian di Katalog) -->
    @if(in_array($kategori, ['Semua layanan', 'Produk'], true))
    <div class="{{ $kategori !== 'Produk' ? 'mt-12' : '' }}">
        <h2 class="font-serif-title text-2xl font-bold text-gray-900 mb-6">Produk</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-6">
            @foreach($produk_display as $p)
                <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm">
                    <div class="h-48 bg-gray-100">
                        <img src="{{ !empty($p['gambar']) ? gambar_url($p['gambar']) : $gambar_default }}" alt="{{ $p['nama'] }}" class="w-full h-full object-cover">
                    </div>
                    <div class="p-5">
                        <h3 class="font-serif-title text-lg font-bold text-gray-900">{{ $p['nama'] }}</h3>
                        <div class="mt-1 flex items-center justify-between text-xs">
                            <span class="font-bold text-gray-900">{{ rupiah($p['harga']) }}</span>
                            @if((int)$p['stok'] <= 0)
                                <span class="px-2 py-0.5 rounded bg-red-50 text-red-600 font-semibold">Stok habis</span>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    @endif
</div>
@endsection
