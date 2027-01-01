<?php

namespace App\Http\Controllers;

use App\Models\Kapster;
use App\Models\Layanan;
use App\Models\Produk;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\UploadGambar;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function index()
    {
        $kapster_list = Kapster::all();
        $kasir_list = User::where('role', 'kasir')->get();
        $layanan_list = Layanan::all();
        $produk_list = Produk::orderBy('id')->get();
        $kasir_aktif = $kasir_list->where('status', 'Aktif')->count();
        $hari_ini_str = tanggal_id(date('Y-m-d'));

        // Jumlah antrean menunggu hari ini per kapster (untuk peringatan saat kapster diubah menjadi libur)
        $antrean_kapster = Transaksi::where('status_layanan', 'Menunggu')->where('tanggal', date('Y-m-d'))
            ->selectRaw('kapster_id, COUNT(*) AS n')->groupBy('kapster_id')->pluck('n', 'kapster_id');

        return view('admin.dashboard', compact('kapster_list', 'kasir_list', 'layanan_list', 'produk_list', 'kasir_aktif', 'hari_ini_str', 'antrean_kapster'));
    }

    // ------------------------------------------------------------------ Kapster
    public function kapsterStore(Request $request)
    {
        if ($e = $this->errKapster($request)) {
            return $this->gagal($e);
        }
        do {
            $id = 'KPS-'.str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT);
        } while (Kapster::where('id', $id)->exists());

        Kapster::create([
            'id' => $id, 'nama' => trim($request->input('nama')), 'status' => $request->input('status'),
        ]);

        return $this->sukses('Kapster baru berhasil ditambahkan.');
    }

    public function kapsterUpdate(Request $request, Kapster $kapster)
    {
        if ($e = $this->errKapster($request)) {
            return $this->gagal($e);
        }
        if ($request->input('status') === 'Nonaktif'
            && Transaksi::where('kapster_id', $kapster->id)->whereIn('status_layanan', ['Menunggu', 'Sedang Dilayani'])->exists()) {
            return $this->gagal('Kapster tidak bisa dinonaktifkan karena masih memiliki antrean aktif. Selesaikan atau batalkan antreannya dulu.');
        }
        $kapster->update([
            'nama' => trim($request->input('nama')), 'status' => $request->input('status'),
        ]);

        return $this->sukses('Data kapster berhasil diperbarui.');
    }

    // ------------------------------------------------------------------ Kasir
    public function kasirStore(Request $request)
    {
        if ($e = $this->errKasir($request, true)) {
            return $this->gagal($e);
        }
        $email = trim((string) $request->input('email'));
        if (User::where('email', $email)->exists()) {
            return $this->gagal('Email kasir sudah terdaftar.');
        }
        $pw = trim((string) $request->input('password'));
        User::create([
            'nama' => trim($request->input('nama')), 'email' => $email, 'no_hp' => trim((string) $request->input('no_hp')),
            'password' => $pw !== '' ? $pw : '123456', 'role' => 'kasir', 'status' => 'Aktif',
        ]);

        return $this->sukses('Akun kasir berhasil dibuat.');
    }

    public function kasirUpdate(Request $request, User $kasir)
    {
        if ($e = $this->errKasir($request, false)) {
            return $this->gagal($e);
        }
        $email = trim((string) $request->input('email'));
        if (User::where('email', $email)->where('id', '!=', $kasir->id)->exists()) {
            return $this->gagal('Email kasir sudah terdaftar.');
        }
        $data = [
            'nama' => trim($request->input('nama')), 'email' => $email,
            'no_hp' => trim((string) $request->input('no_hp')), 'status' => $request->input('status'),
        ];
        if (! empty($request->input('password'))) {
            $data['password'] = (string) $request->input('password');
        }
        $kasir->update($data);

        return $this->sukses('Data kasir berhasil diperbarui.');
    }

    // ------------------------------------------------------------------ Layanan
    public function layananStore(Request $request)
    {
        if ($e = $this->errLayanan($request)) {
            return $this->gagal($e);
        }
        do {
            $id = 'LYN-'.str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT);
        } while (Layanan::where('id', $id)->exists());

        $upload = UploadGambar::simpan($request, 'gambar_file', 'layanan', $galat);
        $url = trim((string) $request->input('gambar'));
        if ($galat) {
            return $this->gagal($galat);
        }
        if ($url !== '' && (! preg_match('#^https?://#i', $url) || strlen($url) > 255)) {
            return $this->gagal('URL gambar harus diawali http:// atau https:// (maksimal 255 karakter).');
        }

        Layanan::create([
            'id' => $id, 'nama' => trim($request->input('nama')), 'kategori' => $request->input('kategori'),
            'durasi' => (int) $request->input('durasi'), 'harga' => (int) $request->input('harga'),
            'status' => $request->input('status', 'Aktif'),
            'gambar' => $upload ?: ($url ?: 'https://images.unsplash.com/photo-1599351431202-1e0f0137899a?auto=format&fit=crop&w=800&q=80'),
        ]);

        return $this->sukses('Layanan baru berhasil ditambahkan.');
    }

    public function layananUpdate(Request $request, Layanan $layanan)
    {
        if ($e = $this->errLayanan($request)) {
            return $this->gagal($e);
        }
        $status = $request->input('status', $layanan->status);
        if ($status === 'Nonaktif'
            && Transaksi::where('layanan_id', $layanan->id)->whereIn('status_layanan', ['Menunggu', 'Sedang Dilayani'])->exists()) {
            return $this->gagal('Layanan tidak bisa dinonaktifkan karena masih dipakai antrean aktif. Selesaikan atau batalkan antreannya dulu.');
        }
        $upload = UploadGambar::simpan($request, 'gambar_file', 'layanan', $galat);
        if ($galat) {
            return $this->gagal($galat);
        }
        $url = trim((string) $request->input('gambar'));
        if ($url !== '' && (! preg_match('#^https?://#i', $url) || strlen($url) > 255)) {
            return $this->gagal('URL gambar harus diawali http:// atau https:// (maksimal 255 karakter).');
        }
        // Prioritas: file baru dari perangkat, lalu URL baru; kosong berarti gambar lama dipertahankan
        $lama = $layanan->gambar ?: null;
        $baru = $upload ?: ($url !== '' ? $url : $lama);

        $layanan->update([
            'nama' => trim($request->input('nama')), 'kategori' => $request->input('kategori'),
            'durasi' => (int) $request->input('durasi'), 'harga' => (int) $request->input('harga'),
            'status' => $status, 'gambar' => $baru,
        ]);
        if ($lama && $lama !== $baru) {
            UploadGambar::hapus($lama);
        }

        return $this->sukses('Data layanan berhasil diperbarui.');
    }

    // ------------------------------------------------------------------ Produk
    public function produkStore(Request $request)
    {
        if ($e = $this->errProduk($request, null)) {
            return $this->gagal($e);
        }
        $upload = UploadGambar::simpan($request, 'gambar_file', 'produk', $galat);
        if ($galat) {
            return $this->gagal($galat);
        }
        Produk::create([
            'nama' => trim($request->input('nama')), 'harga' => (int) $request->input('harga'), 'stok' => (int) $request->input('stok'),
            'gambar' => $upload ?: (trim((string) $request->input('gambar')) ?: null),
        ]);

        return $this->sukses('Produk baru berhasil ditambahkan.');
    }

    public function produkUpdate(Request $request, Produk $produk)
    {
        if ($e = $this->errProduk($request, $produk)) {
            return $this->gagal($e);
        }
        $upload = UploadGambar::simpan($request, 'gambar_file', 'produk', $galat);
        if ($galat) {
            return $this->gagal($galat);
        }
        $lama = $produk->gambar ?: null;
        $baru = $upload ?: (trim((string) $request->input('gambar')) ?: null);
        $produk->update([
            'nama' => trim($request->input('nama')), 'harga' => (int) $request->input('harga'),
            'stok' => (int) $request->input('stok'), 'gambar' => $baru,
        ]);
        if ($lama && $lama !== $baru) {
            UploadGambar::hapus($lama);
        }

        return $this->sukses('Data produk berhasil diperbarui.');
    }

    public function produkDestroy(Produk $produk)
    {
        $lama = $produk->gambar ?: null;
        $produk->delete();
        UploadGambar::hapus($lama);

        return $this->sukses('Produk berhasil dihapus.');
    }

    // ------------------------------------------------------------------ Validasi (pesan sama dengan aplikasi lama)
    private function errNama(Request $r, string $pesan = 'Nama wajib diisi (maksimal 100 karakter).'): ?string
    {
        $n = trim((string) $r->input('nama'));

        return ($n === '' || mb_strlen($n) > 100) ? $pesan : null;
    }

    private function errKapster(Request $r): ?string
    {
        if (! in_array($r->input('status'), Kapster::STATUS, true)) {
            return 'Status kapster tidak valid.';
        }

        return $this->errNama($r);
    }

    private function errKasir(Request $r, bool $baru): ?string
    {
        $em = trim((string) $r->input('email'));
        $hp = trim((string) $r->input('no_hp'));
        $pw = (string) $r->input('password');

        if (! filter_var($em, FILTER_VALIDATE_EMAIL)) {
            return 'Format email tidak valid.';
        }
        if ($hp !== '' && ! preg_match('/^[0-9]{1,15}$/', $hp)) {
            return 'Nomor HP hanya boleh berisi angka (maksimal 15 digit).';
        }
        if ($baru && $pw !== '' && strlen($pw) < 6) {
            return 'Kata sandi minimal 6 karakter (kosongkan untuk memakai default 123456).';
        }
        if (! $baru && $pw !== '' && strlen($pw) < 6) {
            return 'Kata sandi baru minimal 6 karakter.';
        }
        if (! $baru && ! in_array($r->input('status'), ['Aktif', 'Libur', 'Nonaktif'], true)) {
            return 'Status kasir tidak valid.';
        }

        return $this->errNama($r);
    }

    private function errLayanan(Request $r): ?string
    {
        $dur = (string) $r->input('durasi');
        $r->merge(['harga' => str_replace(['.', ' '], '', (string) $r->input('harga'))]);
        $hrg = (string) $r->input('harga');
        if (! in_array($r->input('kategori'), ['Potong rambut', 'Paket grooming'], true)) {
            return 'Kategori layanan tidak valid.';
        }
        if (! in_array($r->input('status', 'Aktif'), Layanan::STATUS, true)) {
            return 'Status layanan tidak valid.';
        }
        if (! ctype_digit($dur) || (int) $dur < 1 || (int) $dur > 480) {
            return 'Durasi harus berupa angka menit (1-480).';
        }
        if (! ctype_digit($hrg) || (int) $hrg > 100000000) {
            return 'Harga harus berupa angka tanpa titik atau koma.';
        }

        return $this->errNama($r);
    }

    private function errProduk(Request $r, ?Produk $produk): ?string
    {
        $r->merge(['harga' => str_replace(['.', ' '], '', (string) $r->input('harga'))]);
        $hrg = (string) $r->input('harga');
        $stk = (string) $r->input('stok');
        $gbr = trim((string) $r->input('gambar'));

        if ($this->errNama($r) !== null) {
            return 'Nama produk wajib diisi (maksimal 100 karakter).';
        }
        if (! ctype_digit($hrg) || (int) $hrg > 100000000) {
            return 'Harga produk harus berupa angka tanpa titik atau koma.';
        }
        if (! ctype_digit($stk) || (int) $stk > 100000) {
            return 'Stok produk harus berupa angka bulat.';
        }
        // Teks gambar yang sah: kosong, URL http(s), atau (saat edit) path unggahan milik produk itu sendiri.
        $ok = ($gbr === '') || (strlen($gbr) <= 255 && preg_match('#^https?://#i', $gbr));
        if (! $ok && $produk && UploadGambar::valid($gbr)) {
            $ok = ($produk->gambar === $gbr);
        }

        return $ok ? null : 'URL gambar harus diawali http:// atau https:// (maksimal 255 karakter).';
    }

    private function sukses(string $pesan)
    {
        return redirect()->route('admin.dashboard')->with('msg', $pesan);
    }

    private function gagal(string $pesan)
    {
        return redirect()->route('admin.dashboard')->with('error', $pesan);
    }
}
