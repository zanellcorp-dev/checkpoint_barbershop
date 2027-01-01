@extends('layouts.app')

@section('content')

<div class="max-w-6xl mx-auto px-6 py-8">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="font-serif-title text-3xl font-bold text-gray-900">Dashboard Admin</h1>
            <p class="text-xs text-gray-500 mt-1">{{ $hari_ini_str }}</p>
        </div>
    </div>

    @if($msg)
        <div class="mb-6 p-3 rounded-lg bg-green-50 border border-green-200 text-xs text-green-700">{{ $msg }}</div>
    @endif
    @if($error)
        <div class="mb-6 p-3 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700">{{ $error }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
        <!-- Kolom Kiri (2/3): KPI + Data Kapster + Data Kasir -->
        <div class="lg:col-span-2 space-y-6">
            <!-- 3 Kartu KPI -->
            <div class="grid grid-cols-3 gap-4">
                <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
                    <div class="text-xs text-gray-500 mb-2">Kapster Aktif</div>
                    <div class="text-2xl font-bold text-gray-900">{{ collect($kapster_list)->where('status', 'Aktif')->count() }}</div>
                </div>
                <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
                    <div class="text-xs text-gray-500 mb-2">Total Kasir</div>
                    <div class="text-2xl font-bold text-gray-900">{{ count($kasir_list) }}</div>
                </div>
                <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
                    <div class="text-xs text-gray-500 mb-2">Total Layanan</div>
                    <div class="text-2xl font-bold text-gray-900">{{ count($layanan_list) }}</div>
                </div>
            </div>

            <!-- Data Kapster (kapster tidak dihapus, hanya dinonaktifkan) -->
            <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="font-bold text-base text-gray-900">Data Kapster</h2>
                    <button onclick="bukaModalKapsterTambah()" class="btn-primary text-xs font-semibold px-4 py-2 rounded-lg">
                        + Tambah Kapster
                    </button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="text-gray-400 border-b border-gray-100">
                                <th class="pb-3 font-medium">ID</th>
                                <th class="pb-3 font-medium">Nama</th>
                                                                <th class="pb-3 font-medium">Status</th>
                                <th class="pb-3 text-right font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($kapster_list as $k)
                                <tr>
                                    <td class="py-3.5 font-semibold text-gray-700">{{ $k['id'] }}</td>
                                    <td class="py-3.5 font-bold text-gray-900">{{ $k['nama'] }}</td>
                                                                        <td class="py-3.5">
                                        <span class="px-2.5 py-1 rounded text-[11px] font-semibold {{ ['Aktif' => 'bg-green-100 text-green-700', 'Libur' => 'bg-yellow-100 text-yellow-700'][$k['status']] ?? 'bg-gray-200 text-gray-600' }}">
                                            {{ $k['status'] }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 text-right space-x-1">
                                        <button onclick="bukaModalKapsterEdit({{ js_attr($k['id']) }}, {{ js_attr($k['nama']) }}, {{ js_attr($k['status']) }})" class="px-2.5 py-1 rounded bg-blue-50 text-[#1D4E89] font-medium">Edit</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Data Kasir (Lengkap dengan Edit Sandi & Hapus Aman) -->
            <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="font-bold text-base text-gray-900">Data Kasir</h2>
                    <button onclick="bukaModalKasirTambah()" class="btn-primary text-xs font-semibold px-4 py-2 rounded-lg">
                        + Tambah Kasir
                    </button>
                </div>
                <div class="divide-y divide-gray-100">
                    @foreach($kasir_list as $ks)
                        <div class="py-3.5 flex flex-wrap items-center justify-between gap-3 text-xs">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-full bg-[#1D4E89] text-white font-bold flex items-center justify-center">
                                    {{ strtoupper(substr($ks['nama'], 0, 1)) }}
                                </div>
                                <div>
                                    <div class="font-bold text-gray-900">{{ $ks['nama'] }}</div>
                                    <div class="text-gray-400 text-[11px]">{{ $ks['email'] }} • {{ $ks['no_hp'] }}</div>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-1 rounded text-[11px] font-semibold {{ ['Aktif' => 'bg-green-100 text-green-700', 'Libur' => 'bg-yellow-100 text-yellow-700'][$ks['status']] ?? 'bg-gray-200 text-gray-600' }}">
                                    {{ $ks['status'] }}
                                </span>
                                <button onclick="bukaModalKasirEdit({{ js_attr($ks['id']) }}, {{ js_attr($ks['nama']) }}, {{ js_attr($ks['email']) }}, {{ js_attr($ks['no_hp']) }}, {{ js_attr($ks['status']) }})" class="px-2.5 py-1 rounded bg-blue-50 text-[#1D4E89] font-medium">Edit</button>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-4 bg-[#F8FAFC] p-3.5 rounded-lg text-[11px] text-gray-500">
                    <strong class="text-gray-700 block mb-0.5">Manajemen Akun Kasir.</strong>
                    Admin dapat menambah, mengubah informasi akun, mengubah kata sandi, dan status aktif/nonaktif. Akun kasir tidak dihapus agar riwayat tetap terjaga; nonaktifkan jika kasir sudah tidak bekerja.
                </div>
                <div class="text-[11px] text-gray-400 mt-3">Total kasir aktif hari ini: {{ $kasir_aktif }} dari {{ count($kasir_list) }} akun</div>
            </div>
        </div>

        <!-- Kolom Kanan (1/3): Data Katalog Layanan + Data Produk -->
        <div class="space-y-6">
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <div class="flex justify-between items-center mb-4">
                <h2 class="font-bold text-base text-gray-900">Data Katalog</h2>
                <button onclick="bukaModalLayananTambah()" class="btn-primary text-xs font-semibold px-3.5 py-2 rounded-lg">
                    + Tambah Layanan
                </button>
            </div>
            <div class="divide-y divide-gray-100">
                @foreach($layanan_list as $l)
                    <div class="py-4 flex items-center justify-between text-xs">
                        <div>
                            <div class="text-[10px] text-gray-400">{{ $l['id'] }}</div>
                            <div class="font-bold text-gray-900 text-sm">{{ $l['nama'] }}
                                @if ($l['status'] === 'Nonaktif')<span class="ml-1 px-1.5 py-0.5 rounded bg-gray-200 text-gray-600 text-[10px] font-semibold align-middle">Nonaktif</span>@endif
                            </div>
                            <div class="text-gray-500 mt-0.5">{{ $l['kategori'] }} - {{ $l['durasi'] }} menit</div>
                            <div class="font-bold text-[#1D4E89] mt-1">{{ rupiah($l['harga']) }}</div>
                        </div>
                        <div class="space-x-1">
                            <button onclick="bukaModalLayananEdit({{ js_attr($l['id']) }}, {{ js_attr($l['nama']) }}, {{ js_attr($l['kategori']) }}, {{ js_attr((string)$l['durasi']) }}, {{ js_attr((string)$l['harga']) }}, {{ js_attr($l['status']) }}, {{ js_attr($l['gambar'] ?? '') }})" class="px-2.5 py-1 rounded bg-blue-50 text-[#1D4E89] font-medium">Edit</button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Data Produk (hanya Admin yang mengelola; kasir hanya melihat stok) -->
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <div class="flex justify-between items-center mb-4">
                <h2 class="font-bold text-base text-gray-900">Data Produk</h2>
                <button onclick="bukaModalProdukTambah()" class="btn-primary text-xs font-semibold px-3.5 py-2 rounded-lg">
                    + Tambah Produk
                </button>
            </div>
            <div class="divide-y divide-gray-100">
                @foreach($produk_list as $p)
                    <div class="py-4 flex items-center justify-between text-xs">
                        <div>
                            <div class="font-bold text-gray-900 text-sm">{{ $p['nama'] }}</div>
                            <div class="text-gray-500 mt-0.5">Stok: {{ (int)$p['stok'] }}</div>
                            <div class="font-bold text-[#1D4E89] mt-1">{{ rupiah($p['harga']) }}</div>
                        </div>
                        <div class="space-x-1">
                            <button onclick="bukaModalProdukEdit({{ js_attr((int)$p['id']) }}, {{ js_attr($p['nama']) }}, {{ js_attr((string)(int)$p['harga']) }}, {{ js_attr((string)(int)$p['stok']) }}, {{ js_attr($p['gambar'] ?? '') }})" class="px-2.5 py-1 rounded bg-blue-50 text-[#1D4E89] font-medium">Edit</button>
                            <form method="POST" action="{{ route('admin.produk.destroy', (int)$p['id']) }}" class="inline" onsubmit="return confirm('Hapus produk ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 rounded bg-red-50 text-red-600 font-medium">Hapus</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        </div>
    </div>
</div>

<!-- Modal Produk (Tambah/Edit) -->
<div id="modalProduk" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center p-4 z-50">
    <div class="bg-white rounded-xl max-w-sm w-full p-6">
        <h3 id="modalProdukTitle" class="font-bold text-base mb-3">Tambah Produk</h3>
        <form method="POST" enctype="multipart/form-data" id="formProduk" action="{{ route('admin.produk.store') }}" data-store="{{ route('admin.produk.store') }}" data-update="{{ route('admin.produk.update', '__ID__') }}" class="space-y-3 text-xs">
            @csrf
            <input type="hidden" name="_method" id="produkAction" value="POST">
            <input type="hidden" name="id" id="produkId">
            <div>
                <label class="block mb-1 font-medium text-gray-700">Nama Produk</label>
                <input type="text" name="nama" id="produkNama" required placeholder="Nama Produk" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block mb-1 font-medium text-gray-700">Harga (Rp)</label>
                <input type="text" inputmode="numeric" autocomplete="off" name="harga" id="produkHarga" required placeholder="50.000" oninput="formatRibuan(this)" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block mb-1 font-medium text-gray-700">Stok</label>
                <input type="number" name="stok" id="produkStok" min="0" required placeholder="10" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block mb-1 font-medium text-gray-700">Gambar (Opsional)</label>
                <input type="file" name="gambar_file" accept="image/jpeg,image/png,image/webp" class="w-full px-3 py-2 border rounded-lg bg-white">
                <p class="text-[10px] text-gray-400 mt-1">JPG/PNG/WEBP, maksimal 2 MB. Atau isi URL di bawah.</p>
                <input type="text" name="gambar" id="produkGambar" placeholder="https://..." class="w-full px-3 py-2 border rounded-lg mt-1">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modalProduk').classList.add('hidden')" class="px-3 py-1.5 text-gray-600">Batal</button>
                <button type="submit" class="btn-primary px-4 py-2 rounded-lg font-semibold">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Kapster (Tambah/Edit) -->
<div id="modalKapster" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center p-4 z-50">
    <div class="bg-white rounded-xl max-w-sm w-full p-6">
        <h3 id="modalKapsterTitle" class="font-bold text-base mb-3">Tambah Kapster Baru</h3>
        <form method="POST" id="formKapster" action="{{ route('admin.kapster.store') }}" data-store="{{ route('admin.kapster.store') }}" data-update="{{ route('admin.kapster.update', '__ID__') }}" class="space-y-3 text-xs">
            @csrf
            <input type="hidden" name="_method" id="kapsterAction" value="POST">
            <input type="hidden" name="id" id="kapsterId">
            <div>
                <label class="block mb-1 font-medium text-gray-700">Nama Kapster</label>
                <input type="text" name="nama" id="kapsterNama" required placeholder="Nama Kapster" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block mb-1 font-medium text-gray-700">Status</label>
                <select name="status" id="kapsterStatus" class="w-full px-3 py-2 border rounded-lg">
                    <option value="Aktif">Aktif</option>
                    <option value="Libur">Libur (sementara)</option>
                    <option value="Nonaktif">Nonaktif (sudah keluar)</option>
                </select>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modalKapster').classList.add('hidden')" class="px-3 py-1.5 text-gray-600">Batal</button>
                <button type="submit" class="btn-primary px-4 py-2 rounded-lg font-semibold">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Kasir (Tambah/Edit) -->
<div id="modalKasir" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center p-4 z-50">
    <div class="bg-white rounded-xl max-w-sm w-full p-6">
        <h3 id="modalKasirTitle" class="font-bold text-base mb-3">Tambah Akun Kasir</h3>
        <form method="POST" id="formKasir" action="{{ route('admin.kasir.store') }}" data-store="{{ route('admin.kasir.store') }}" data-update="{{ route('admin.kasir.update', '__ID__') }}" class="space-y-3 text-xs">
            @csrf
            <input type="hidden" name="_method" id="kasirAction" value="POST">
            <input type="hidden" name="id" id="kasirId">
            <div>
                <label class="block mb-1 font-medium text-gray-700">Nama Lengkap</label>
                <input type="text" name="nama" id="kasirNama" required placeholder="Nama Kasir" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block mb-1 font-medium text-gray-700">Email Login</label>
                <input type="email" name="email" id="kasirEmail" required placeholder="Email" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block mb-1 font-medium text-gray-700">Nomor HP / WhatsApp</label>
                <input type="text" name="no_hp" id="kasirNoHp" required placeholder="No HP" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block mb-1 font-medium text-gray-700">Kata Sandi <span id="pwdHint" class="text-gray-400">(Default: 123456)</span></label>
                <div class="relative">
                    <input type="password" name="password" id="kasirPassword" placeholder="Kosongkan jika tidak diubah" class="w-full px-3 py-2 pr-24 border rounded-lg">
                    <button type="button" onclick="togglePw('kasirPassword', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-gray-400 hover:text-gray-600">Lihat</button>
                </div>
            </div>
            <div id="statusKasirDiv" class="hidden">
                <label class="block mb-1 font-medium text-gray-700">Status Akun</label>
                <select name="status" id="kasirStatus" class="w-full px-3 py-2 border rounded-lg">
                    <option value="Aktif">Aktif</option>
                    <option value="Libur">Libur (sementara)</option>
                    <option value="Nonaktif">Nonaktif (sudah keluar)</option>
                </select>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modalKasir').classList.add('hidden')" class="px-3 py-1.5 text-gray-600">Batal</button>
                <button type="submit" class="btn-primary px-4 py-2 rounded-lg font-semibold">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Layanan (Tambah/Edit) -->
<div id="modalLayanan" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center p-4 z-50">
    <div class="bg-white rounded-xl max-w-sm w-full p-6">
        <h3 id="modalLayananTitle" class="font-bold text-base mb-3">Tambah Layanan Katalog</h3>
        <form method="POST" enctype="multipart/form-data" id="formLayanan" action="{{ route('admin.layanan.store') }}" data-store="{{ route('admin.layanan.store') }}" data-update="{{ route('admin.layanan.update', '__ID__') }}" class="space-y-3 text-xs">
            @csrf
            <input type="hidden" name="_method" id="layananAction" value="POST">
            <input type="hidden" name="id" id="layananId">
            <div>
                <label class="block mb-1 font-medium text-gray-700">Nama Layanan</label>
                <input type="text" name="nama" id="layananNama" required placeholder="Nama Layanan" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block mb-1 font-medium text-gray-700">Kategori</label>
                <select name="kategori" id="layananKategori" class="w-full px-3 py-2 border rounded-lg">
                    <option value="Potong rambut">Potong rambut</option>
                    <option value="Paket grooming">Paket grooming</option>
                </select>
            </div>
            <div>
                <label class="block mb-1 font-medium text-gray-700">Durasi (Menit)</label>
                <input type="number" name="durasi" id="layananDurasi" required placeholder="30" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block mb-1 font-medium text-gray-700">Harga (Rp)</label>
                <input type="text" inputmode="numeric" autocomplete="off" name="harga" id="layananHarga" required placeholder="35.000" oninput="formatRibuan(this)" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block mb-1 font-medium text-gray-700">Status</label>
                <select name="status" id="layananStatus" class="w-full px-3 py-2 border rounded-lg">
                    <option value="Aktif">Aktif (tampil di katalog)</option>
                    <option value="Nonaktif">Nonaktif (disembunyikan, riwayat tetap tersimpan)</option>
                </select>
            </div>
            <div id="gambarLayananDiv">
                <label class="block mb-1 font-medium text-gray-700">Gambar (Opsional)</label>
                <input type="file" name="gambar_file" accept="image/jpeg,image/png,image/webp" class="w-full px-3 py-2 border rounded-lg bg-white">
                <p class="text-[10px] text-gray-400 mt-1">JPG/PNG/WEBP, maksimal 2 MB. Atau isi URL di bawah.</p>
                <input type="text" name="gambar" id="layananGambar" placeholder="https://..." class="w-full px-3 py-2 border rounded-lg mt-1">
                <p id="layananGambarInfo" class="hidden text-[10px] text-gray-400 mt-1">Kosongkan jika tidak ingin mengganti gambar saat ini.</p>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modalLayanan').classList.add('hidden')" class="px-3 py-1.5 text-gray-600">Batal</button>
                <button type="submit" class="btn-primary px-4 py-2 rounded-lg font-semibold">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
// Tambah = POST ke route store; Edit = PUT ke route update (id disisipkan ke URL)
function formatRibuan(el) {
    const digit = el.value.replace(/\D/g, '');
    el.value = digit ? Number(digit).toLocaleString('id-ID') : '';
}
function isiHarga(id, nilai) {
    const el = document.getElementById(id);
    el.value = nilai;
    formatRibuan(el);
}
function togglePw(id, btn) {
    const el = document.getElementById(id);
    const tampil = el.type === 'password';
    el.type = tampil ? 'text' : 'password';
    btn.innerText = tampil ? 'Sembunyikan' : 'Lihat';
}
function modeForm(formId, methodId, id) {
    const f = document.getElementById(formId);
    const m = document.getElementById(methodId);
    if (id === undefined) {
        f.action = f.dataset.store;
        m.value = 'POST';
    } else {
        f.action = f.dataset.update.replace('__ID__', encodeURIComponent(id));
        m.value = 'PUT';
    }
}
const ANTREAN_KAPSTER = @json($antrean_kapster);
document.getElementById('formKapster').addEventListener('submit', function (e) {
    const id = document.getElementById('kapsterId').value;
    const status = document.getElementById('kapsterStatus').value;
    const n = ANTREAN_KAPSTER[id] || 0;
    if (id && statusKapsterAwal === 'Aktif' && status !== 'Aktif' && n > 0) {
        const lanjut = confirm('Kapster ini punya ' + n + ' antrean menunggu hari ini. Antrean itu harus dipindahkan ke kapster lain oleh kasir atau pelanggan. Tetap ubah statusnya?');
        if (!lanjut) { e.preventDefault(); }
    }
});

function bukaModalKapsterTambah() {
    document.getElementById('modalKapsterTitle').innerText = 'Tambah Kapster Baru';
    modeForm('formKapster', 'kapsterAction');
    document.getElementById('kapsterId').value = '';
    document.getElementById('kapsterNama').value = '';
    document.getElementById('kapsterStatus').value = 'Aktif';
    document.getElementById('modalKapster').classList.remove('hidden');
}
let statusKapsterAwal = 'Aktif';
function bukaModalKapsterEdit(id, nama, status) {
    statusKapsterAwal = status;
    document.getElementById('modalKapsterTitle').innerText = 'Edit Data Kapster';
    modeForm('formKapster', 'kapsterAction', id);
    document.getElementById('kapsterId').value = id;
    document.getElementById('kapsterNama').value = nama;
    document.getElementById('kapsterStatus').value = status;
    document.getElementById('modalKapster').classList.remove('hidden');
}

function bukaModalProdukTambah() {
    document.getElementById('modalProdukTitle').innerText = 'Tambah Produk';
    modeForm('formProduk', 'produkAction');
    document.getElementById('produkId').value = '';
    document.getElementById('produkNama').value = '';
    document.getElementById('produkHarga').value = '';
    document.getElementById('produkStok').value = '';
    document.getElementById('produkGambar').value = '';
    document.getElementById('modalProduk').classList.remove('hidden');
}
function bukaModalProdukEdit(id, nama, harga, stok, gambar) {
    document.getElementById('modalProdukTitle').innerText = 'Edit Produk';
    modeForm('formProduk', 'produkAction', id);
    document.getElementById('produkId').value = id;
    document.getElementById('produkNama').value = nama;
    isiHarga('produkHarga', harga);
    document.getElementById('produkStok').value = stok;
    document.getElementById('produkGambar').value = gambar;
    document.getElementById('modalProduk').classList.remove('hidden');
}

function bukaModalKasirTambah() {
    document.getElementById('modalKasirTitle').innerText = 'Tambah Akun Kasir';
    modeForm('formKasir', 'kasirAction');
    document.getElementById('kasirId').value = '';
    document.getElementById('kasirNama').value = '';
    document.getElementById('kasirEmail').value = '';
    document.getElementById('kasirNoHp').value = '';
    document.getElementById('kasirPassword').value = '';
    document.getElementById('pwdHint').innerText = '(Default: 123456)';
    document.getElementById('statusKasirDiv').classList.add('hidden');
    document.getElementById('modalKasir').classList.remove('hidden');
}
function bukaModalKasirEdit(id, nama, email, no_hp, status) {
    document.getElementById('modalKasirTitle').innerText = 'Edit Akun Kasir';
    modeForm('formKasir', 'kasirAction', id);
    document.getElementById('kasirId').value = id;
    document.getElementById('kasirNama').value = nama;
    document.getElementById('kasirEmail').value = email;
    document.getElementById('kasirNoHp').value = no_hp;
    document.getElementById('kasirPassword').value = '';
    document.getElementById('pwdHint').innerText = '(Kosongkan jika tidak diubah)';
    document.getElementById('kasirStatus').value = status;
    document.getElementById('statusKasirDiv').classList.remove('hidden');
    document.getElementById('modalKasir').classList.remove('hidden');
}

function bukaModalLayananTambah() {
    document.getElementById('modalLayananTitle').innerText = 'Tambah Layanan Katalog';
    modeForm('formLayanan', 'layananAction');
    document.getElementById('layananId').value = '';
    document.getElementById('layananNama').value = '';
    document.getElementById('layananDurasi').value = '';
    document.getElementById('layananHarga').value = '';
    document.getElementById('layananStatus').value = 'Aktif';
    document.getElementById('layananGambar').value = '';
    document.getElementById('layananGambarInfo').classList.add('hidden');
    document.getElementById('modalLayanan').classList.remove('hidden');
}
function bukaModalLayananEdit(id, nama, kategori, durasi, harga, status, gambar) {
    document.getElementById('modalLayananTitle').innerText = 'Edit Layanan Katalog';
    modeForm('formLayanan', 'layananAction', id);
    document.getElementById('layananId').value = id;
    document.getElementById('layananNama').value = nama;
    document.getElementById('layananKategori').value = kategori;
    document.getElementById('layananDurasi').value = durasi;
    isiHarga('layananHarga', harga);
    document.getElementById('layananStatus').value = status;
    // Hanya URL luar yang ditampilkan di kolom; gambar dari perangkat dipertahankan bila kolom dikosongkan
    document.getElementById('layananGambar').value = /^https?:/i.test(gambar) ? gambar : '';
    document.getElementById('layananGambarInfo').classList.remove('hidden');
    document.getElementById('modalLayanan').classList.remove('hidden');
}
</script>
@endsection
