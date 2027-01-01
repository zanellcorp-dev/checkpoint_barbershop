@php
    $pengguna = auth()->user();
    $is_logged_in = (bool) $pengguna;
    $role = $pengguna->role ?? 'guest';
    $nama_user = $pengguna->nama ?? 'Tamu';
    $aktif = 'text-[#1D4E89] underline underline-offset-4';
    $biasa = 'text-gray-600 hover:text-gray-900';

    // Staf (kasir, admin, owner) memakai sidebar; pelanggan dan tamu tetap memakai navbar atas
    $staf = in_array($role, ['kasir', 'admin', 'owner'], true);
    $ikon = [
        'dashboard' => 'M3 12l9-9 9 9M5 10v10h14V10',
        'stok' => 'M21 8l-9-5-9 5v8l9 5 9-5V8zM3 8l9 5 9-5M12 13v8',
        'riwayat' => 'M9 5h6M9 9h6M9 13h4M5 3h14v18H5z',
        'admin' => 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0',
        'owner' => 'M3 3v18h18M7 15l4-4 3 3 5-6',
        'harian' => 'M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2z',
        'layanan' => 'M20 12l-8 8-9-9V3h8l9 9zM7.5 7.5h.01',
        'barber' => 'M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8zM23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75',
    ];
    $menu = [];
    if ($role === 'kasir') {
        $menu[] = ['kasir.dashboard', 'Dashboard Kasir', 'dashboard'];
        $menu[] = ['kasir.stok', 'Stok Produk', 'stok'];
        $menu[] = ['kasir.riwayat', 'Riwayat Transaksi', 'riwayat'];
    }
    if ($role === 'admin') {
        $menu[] = ['admin.dashboard', 'Dashboard Admin', 'admin'];
    }
    if ($role === 'owner') {
        $menu[] = ['owner.dashboard', 'Ringkasan', 'owner'];
        $menu[] = ['owner.harian', 'Laporan Harian', 'harian'];
        $menu[] = ['owner.layanan', 'Layanan & Produk', 'layanan'];
        $menu[] = ['owner.stok', 'Stok Produk', 'stok'];
        $menu[] = ['owner.barber', 'Kinerja Barber', 'barber'];
        $menu[] = ['owner.riwayat', 'Riwayat Transaksi', 'riwayat'];
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ trim($__env->yieldContent('title')) !== '' ? trim($__env->yieldContent('title')).' • CHECKPOINT BARBERSHOP' : 'CHECKPOINT BARBERSHOP • Subang' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .font-serif-title { font-family: 'Playfair Display', serif; }
        .btn-primary { background-color: #1D4E89; color: white; transition: background 0.2s; }
        .btn-primary:hover { background-color: #163C6B; }
    </style>
</head>
<body class="bg-[#F8FAFC] text-gray-800 min-h-screen">
@if ($staf)
<div class="min-h-screen lg:flex">
    <div id="sidebarOverlay" class="hidden fixed inset-0 bg-black/40 z-40 lg:hidden print:hidden" onclick="toggleSidebar()"></div>

    <aside id="sidebar" class="fixed lg:sticky top-0 left-0 z-50 h-screen w-64 shrink-0 bg-[#0F172A] text-gray-300 flex flex-col -translate-x-full lg:translate-x-0 transition-transform print:hidden">
        <div class="h-20 px-5 flex items-center gap-3 border-b border-white/10">
            <div class="w-10 h-10 rounded-full bg-black border-2 border-red-600 flex items-center justify-center font-bold text-white text-xs">CP</div>
            <div>
                <div class="font-bold tracking-wider text-sm text-white">CHECKPOINT</div>
                <div class="text-[9px] text-gray-400 tracking-widest uppercase">BARBERSHOP / SUBANG</div>
            </div>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1 text-xs font-semibold">
            <div class="px-3 pb-2 text-[10px] uppercase tracking-widest text-gray-500">Menu</div>
            @foreach ($menu as [$rute, $teks, $kunci])
                <a href="{{ route($rute) }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs($rute) ? 'bg-[#1D4E89] text-white' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="{{ $ikon[$kunci] }}"/></svg>
                    {{ $teks }}
                </a>
            @endforeach
        </nav>

        <div class="p-4 border-t border-white/10">
            <div class="text-xs font-bold text-white truncate">{{ $nama_user }}</div>
            <div class="text-[10px] uppercase text-gray-400 font-semibold mb-3">{{ $role }}</div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" onclick="return confirm('Keluar dari aplikasi?')" class="w-full px-3.5 py-2 rounded-lg bg-red-500/10 hover:bg-red-500/20 text-red-400 text-xs font-semibold transition">Keluar</button>
            </form>
        </div>
    </aside>

    <div class="flex-1 min-w-0 flex flex-col min-h-screen">
        <header class="lg:hidden bg-white border-b border-gray-200 h-14 px-4 flex items-center gap-3 sticky top-0 z-30 print:hidden">
            <button type="button" onclick="toggleSidebar()" aria-label="Buka menu" class="p-2 -ml-2 rounded-lg hover:bg-gray-100">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <div class="font-bold tracking-wider text-sm text-gray-900">CHECKPOINT</div>
        </header>
        <main class="flex-grow">
@yield('content')
        </main>
    </div>
</div>
<script>
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('-translate-x-full');
        document.getElementById('sidebarOverlay').classList.toggle('hidden');
    }
</script>
@else
    <!-- Navbar Header -->
    <header class="bg-white border-b border-gray-200 sticky top-0 z-40">
        <div class="max-w-6xl mx-auto px-6 h-20 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-full bg-black border-2 border-red-600 flex items-center justify-center font-bold text-white text-xs">CP</div>
                <div>
                    <div class="font-bold tracking-wider text-sm text-gray-900">CHECKPOINT</div>
                    <div class="text-[9px] text-gray-400 tracking-widest uppercase">BARBERSHOP / SUBANG</div>
                </div>
            </div>

            <!-- Nav Links -->
            <nav class="hidden md:flex items-center gap-6 text-xs font-semibold">
                @if ($role === 'customer' || $role === 'guest')
                    <a href="{{ route('katalog') }}" class="{{ request()->routeIs('katalog') ? $aktif : $biasa }}">Katalog</a>
                    @if ($is_logged_in)
                        <a href="{{ route('booking') }}" class="{{ request()->routeIs('booking') ? $aktif : $biasa }}">Booking</a>
                        <a href="{{ route('riwayat') }}" class="{{ request()->routeIs('riwayat') ? $aktif : $biasa }}">Booking saya</a>
                    @endif
                @elseif ($role === 'kasir' || $role === 'admin')
                    <a href="{{ route('kasir.dashboard') }}" class="{{ request()->routeIs('kasir.dashboard') ? $aktif : $biasa }}">Dashboard Kasir</a>
                    <a href="{{ route('kasir.stok') }}" class="{{ request()->routeIs('kasir.stok') ? $aktif : $biasa }}">Stok Produk</a>
                    @if ($role === 'admin')
                        <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? $aktif : $biasa }}">Dashboard Admin</a>
                    @endif
                @elseif ($role === 'owner')
                    <a href="{{ route('owner.dashboard') }}" class="{{ request()->routeIs('owner.dashboard') ? $aktif : $biasa }}">Dashboard Owner</a>
                @endif
            </nav>

            <div class="flex items-center gap-3">
                <div class="text-right hidden sm:block">
                    <div class="text-xs font-bold text-gray-900">{{ $nama_user }}</div>
                    <div class="text-[10px] uppercase text-gray-400 font-semibold">{{ $role }}</div>
                </div>
                @if ($is_logged_in)
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" onclick="return confirm('Keluar dari aplikasi?')" class="px-3.5 py-2 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 text-xs font-semibold transition">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('login', ['redirect' => request()->getPathInfo()]) }}" class="btn-primary px-3.5 py-2 rounded-lg text-xs font-semibold transition">Masuk</a>
                @endif
            </div>
        </div>
    </header>
    <main class="flex-grow">
@yield('content')
</main>
<footer class="bg-[#0F172A] text-gray-300 mt-16">
    <div class="max-w-6xl mx-auto px-6 py-10 grid grid-cols-1 md:grid-cols-3 gap-8 text-xs">
        <div>
            <div class="text-white font-bold tracking-wider uppercase mb-1">CHECKPOINT BARBERSHOP</div>
            <div class="text-gray-400 mb-4">@@checkpointbarber</div>
            <div class="text-gray-500 text-[11px]">© {{ date('Y') }} Checkpoint Barbershop</div>
        </div>
        <div>
            <div class="text-gray-300 leading-relaxed">
                Jl. Otto Iskandardinata No.56, Karanganyar,<br>
                Kec. Subang, Kab. Subang
            </div>
        </div>
        <div class="md:text-right text-gray-400">
            <div class="text-white font-medium mb-1">Buka Setiap Hari</div>
            <div>09.00 – 21.00 WIB</div>
        </div>
    </div>
</footer>
@endif
</body>
</html>
