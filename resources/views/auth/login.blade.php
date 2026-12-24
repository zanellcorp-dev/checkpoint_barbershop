<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk • CHECKPOINT BARBERSHOP</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .font-serif-title { font-family: 'Playfair Display', serif; }
        .btn-primary { background-color: #1D4E89; color: white; transition: background 0.2s; }
        .btn-primary:hover { background-color: #153a6b; }
    </style>
</head>
<body class="bg-white min-h-screen flex flex-col lg:flex-row m-0 p-0 overflow-x-hidden">

    <!-- Kolom Kiri: Banner Gambar & Atmosfer Barbershop -->
    <div class="w-full lg:w-1/2 bg-[#0F172A] text-white flex flex-col justify-between p-10 lg:p-14 relative min-h-[400px] lg:min-h-screen">
        <div class="absolute inset-0 z-0 opacity-40 bg-cover bg-center" style="background-image: url('https://images.unsplash.com/photo-1585747860715-2ba37e788b70?auto=format&fit=crop&w=1200&q=80');"></div>
        <div class="absolute inset-0 bg-gradient-to-t from-[#0A0F1D] via-[#0F172A]/80 to-transparent z-0"></div>

        <!-- Header Logo -->
        <div class="relative z-10 flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-white/10 flex items-center justify-center border border-white/20">
                <span class="font-bold text-sm tracking-widest text-white">CP</span>
            </div>
            <div>
                <div class="font-bold tracking-wider text-sm text-white">CHECKPOINT</div>
                <div class="text-[10px] text-gray-400 tracking-widest uppercase">BARBERSHOP / EST. 2025</div>
            </div>
        </div>

        <!-- Bagian Konten Tengah / Bawah -->
        <div class="relative z-10 max-w-lg my-auto py-12">
            <div class="inline-block w-8 h-[2px] bg-red-500 mb-4"></div>
            <p class="text-[11px] text-gray-300 tracking-widest uppercase mb-2">BARBERSHOP PILIHANMU DI SUBANG</p>
            <h1 class="font-serif-title text-4xl xl:text-5xl font-bold leading-tight mb-6 text-white">
                Lebih dari sekadar potong rambut.
            </h1>
            <div class="space-y-1 text-xs text-gray-300 mb-6">
                <p>Jl. Otto Iskandardinata No.56, Karanganyar,</p>
                <p>Kec. Subang, Kab. Subang</p>
            </div>
            <div class="pt-6 border-t border-white/10 flex flex-wrap justify-between items-center gap-2 text-xs text-gray-400">
                <span>Buka setiap hari • 09.00–21.00</span>
                <span class="text-white font-medium">@@checkpointbarber</span>
            </div>
        </div>

        <div class="relative z-10 text-[10px] text-gray-500">&nbsp;</div>
    </div>

    <!-- Kolom Kanan: Form Login -->
    <div class="w-full lg:w-1/2 flex flex-col justify-between p-8 sm:p-12 lg:p-20 bg-white">
        <div>
            <div class="flex items-center justify-between mb-1">
                <div class="text-[11px] font-semibold text-[#1D4E89] tracking-wider uppercase">CHECKPOINT BARBERSHOP</div>
                <a href="{{ route('katalog') }}" class="text-xs text-gray-500 hover:text-[#1D4E89] font-medium">← Kembali ke Katalog</a>
            </div>
            <h2 class="font-serif-title text-3xl font-bold text-gray-900 mb-2">Selamat datang kembali.</h2>
            <p class="text-xs text-gray-500 mb-8">Masuk dan atur jadwal potong rambutmu di Checkpoint.</p>

            @if($error)
                <div class="mb-6 p-3 rounded-lg bg-red-50 border border-red-200 text-xs text-red-600">{{ $error }}</div>
            @endif
            @if($success)
                <div class="mb-6 p-3 rounded-lg bg-green-50 border border-green-200 text-xs text-green-700">{{ $success }}</div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="redirect" value="{{ $redirect_target }}">
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1.5">Alamat email</label>
                    <input type="email" name="email" id="emailInput" required placeholder="nama@email.com" class="w-full px-3.5 py-3 border border-gray-200 rounded-lg text-xs focus:outline-none focus:border-[#1D4E89] transition">
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1.5">Kata sandi</label>
                    <div class="relative">
                        <input type="password" name="password" id="passInput" required placeholder="Masukkan kata sandi" class="w-full px-3.5 py-3 border border-gray-200 rounded-lg text-xs focus:outline-none focus:border-[#1D4E89] transition">
                        <button type="button" onclick="togglePass()" id="toggleBtn" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs text-gray-400 hover:text-gray-600">Lihat</button>
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs pt-1">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="ingat" class="rounded border-gray-300 text-[#1D4E89] focus:ring-[#1D4E89]">
                        <span class="text-gray-600">Ingat saya</span>
                    </label>
                    <a href="#" onclick="alert('Untuk reset kata sandi, silakan hubungi admin Checkpoint Barbershop.')" class="text-[#1D4E89] hover:underline font-medium">Lupa kata sandi?</a>
                </div>

                <button type="submit" class="w-full py-3 mt-2 btn-primary rounded-lg text-xs font-semibold tracking-wide">
                    Masuk
                </button>
            </form>

            <div class="mt-8 text-center text-xs">
                <span class="text-gray-500">Baru di sini?</span>
                <button onclick="document.getElementById('modalDaftar').classList.remove('hidden')" class="text-[#1D4E89] font-semibold hover:underline ml-1">Daftar sekarang</button>
            </div>

            <p class="text-[11px] text-center text-gray-400 mt-4 leading-relaxed">
                Dengan masuk, kamu menyetujui Syarat & Ketentuan<br>dan Kebijakan Privasi kami.
            </p>
        </div>

        <!-- Footer Bawah -->
        <div class="mt-12 pt-6 border-t border-gray-100 flex justify-between items-center text-[11px] text-gray-400">
            <span>© {{ date('Y') }} Checkpoint Barbershop</span>
            <a href="#" class="hover:text-gray-600">Butuh bantuan?</a>
        </div>
    </div>

    <!-- Modal Registrasi Customer -->
    <div id="modalDaftar" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center p-4 z-50">
        <div class="bg-white rounded-xl max-w-md w-full p-6 shadow-xl">
            <h3 class="font-serif-title text-xl font-bold mb-1">Daftar Akun Customer</h3>
            <p class="text-xs text-gray-500 mb-4">Akun kasir & staf dibuat langsung oleh Admin.</p>
            <form method="POST" action="{{ route('register') }}" class="space-y-3" onsubmit="return cekKonfirmasi(this)">
                @csrf
                <input type="hidden" name="redirect" value="{{ $redirect_target }}">
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Nama Lengkap</label>
                    <input type="text" name="nama" required placeholder="Nama Lengkap" class="w-full px-3 py-2 border rounded-lg text-xs focus:outline-none focus:border-[#1D4E89]">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Alamat Email</label>
                    <input type="email" name="email" required placeholder="nama@email.com" class="w-full px-3 py-2 border rounded-lg text-xs focus:outline-none focus:border-[#1D4E89]">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Nomor WhatsApp</label>
                    <input type="text" name="no_hp" required inputmode="numeric" pattern="[0-9]{1,15}" maxlength="15" oninput="this.value=this.value.replace(/[^0-9]/g,'').slice(0,15)" placeholder="0812..." class="w-full px-3 py-2 border rounded-lg text-xs focus:outline-none focus:border-[#1D4E89]">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Kata Sandi</label>
                    <div class="relative">
                        <input type="password" name="password" id="regPass" required minlength="6" placeholder="Minimal 6 karakter" class="w-full px-3 py-2 pr-20 border rounded-lg text-xs focus:outline-none focus:border-[#1D4E89]">
                        <button type="button" onclick="togglePw('regPass', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-gray-400 hover:text-gray-600">Lihat</button>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Konfirmasi Kata Sandi</label>
                    <div class="relative">
                        <input type="password" name="password_confirmation" id="regPass2" required placeholder="Ulangi kata sandi" class="w-full px-3 py-2 pr-20 border rounded-lg text-xs focus:outline-none focus:border-[#1D4E89]">
                        <button type="button" onclick="togglePw('regPass2', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-gray-400 hover:text-gray-600">Lihat</button>
                    </div>
                </div>
                <p id="pwMismatch" class="hidden text-[11px] text-red-600 -mt-1">Konfirmasi kata sandi tidak sama.</p>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="document.getElementById('modalDaftar').classList.add('hidden')" class="px-3 py-1.5 text-xs text-gray-600 hover:bg-gray-100 rounded-lg">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-[#1D4E89] text-white rounded-lg text-xs font-semibold hover:bg-[#163C6B]">Daftar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function togglePw(id, btn) {
            const el = document.getElementById(id);
            const tampil = el.type === 'password';
            el.type = tampil ? 'text' : 'password';
            btn.innerText = tampil ? 'Sembunyikan' : 'Lihat';
        }
        function cekKonfirmasi(form) {
            const sama = form.password.value === form.password_confirmation.value;
            document.getElementById('pwMismatch').classList.toggle('hidden', sama);
            return sama;
        }
        function togglePass() {
            const pwd = document.getElementById('passInput');
            const btn = document.getElementById('toggleBtn');
            if (pwd.type === 'password') {
                pwd.type = 'text';
                btn.innerText = 'Sembunyikan';
            } else {
                pwd.type = 'password';
                btn.innerText = 'Lihat';
            }
        }
    </script>
</body>
</html>
