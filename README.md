# Checkpoint Barbershop — Laravel 12

Aplikasi booking dan kasir **Checkpoint Barbershop (Subang)**, hasil migrasi dari PHP native ke **Laravel 12**,
lalu dikembangkan: kapster dan layanan tidak dihapus (dinonaktifkan), laporan owner, riwayat per hari,
pembaruan otomatis, dan penanganan kapster yang berhalangan.

## Persyaratan
- PHP **8.2 atau lebih baru** (Laravel 12 mendukung PHP 8.2 – 8.5). **XAMPP lama bisa membawa PHP 8.0/8.1 dan tidak akan jalan.**
  Cek dengan `php -v`.
- [Composer](https://getcomposer.org/Composer-Setup.exe)
- MySQL / MariaDB (XAMPP sudah cukup)

## Instalasi (database baru + data demo)
1. Nyalakan **MySQL** di XAMPP, buka phpMyAdmin, buat database kosong `db_checkpoint_barber` (utf8mb4).
2. Buka terminal / CMD di folder proyek, lalu:

```bat
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

3. Buka **http://127.0.0.1:8000** (jangan lewat `localhost/nama-folder` di htdocs; Laravel harus dijalankan dengan `php artisan serve`).

Pengaturan koneksi ada di `.env` (`DB_DATABASE=db_checkpoint_barber`, user `root`, tanpa password).
Untuk demo, ubah `APP_DEBUG=false` di `.env` agar pesan error teknis tidak tampil.

### Memakai database lama yang sudah ada
Gunakan langkah yang sama dengan `php artisan migrate` (tanpa `--seed`). Migrasi tidak mengubah data:
tabel yang sudah ada dilewati, hanya perubahan struktur yang ditambahkan. Gambar lama: salin folder `uploads\`
aplikasi lama ke `public\uploads\`.

### Akun demo (hanya dari seeder)

| Role | Email | Kata sandi |
|---|---|---|
| Admin | admin@checkpoint.id | admin123 |
| Owner | owner@checkpoint.id | owner123 |
| Kasir | kasir@checkpoint.id | kasir123 |
| Customer | customer@example.com | customer123 |

## Halaman dan hak akses

| URL | Halaman | Role |
|---|---|---|
| `/login` (+ `POST /register`) | Masuk dan daftar | semua |
| `/katalog` | Katalog layanan, paket grooming, dan produk | publik |
| `/booking` | Form booking | customer, kasir |
| `/riwayat` | Booking saya | customer |
| `/kasir` | Dashboard kasir: antrean, walk-in, pembayaran | **kasir** |
| `/kasir/riwayat` | Riwayat transaksi dan pembelian produk (per hari) | **kasir** |
| `/kasir/stok` | Stok produk | **kasir** |
| `/admin` | Kelola kapster, kasir, layanan, produk | **admin** |
| `/owner` | Laporan dan grafik | **owner** |
| `POST /logout` | Keluar | login |

Admin tidak lagi membuka halaman kasir; admin mengelola data master lewat `/admin`.

## Aturan bisnis penting
- **Slot 30 menit, 09.00–20.30.** Pelanggan terakhir (booking maupun walk-in) diterima sampai **20.30**; yang sudah
  masuk antrean tetap dilayani walau selesai lewat 21.00.
- **Siapa cepat dia dapat.** Dua pelanggan pada kapster dan jam yang sama: yang lebih dulu menekan Booking mendapat slot,
  yang kedua ditolak walau memilih layanan lain. Walk-in memakai kunci yang sama.
- **Tombol "Mulai Dilayani"** untuk booking baru terbuka 15 menit sebelum jam booking; walk-in selalu boleh.
- **Kapster, layanan, dan akun kasir tidak dihapus**, hanya diberi status agar riwayat transaksi tetap utuh:
  kapster dan kasir **Aktif / Libur / Nonaktif**, layanan **Aktif / Nonaktif**. Kapster tidak tampil di booking
  kecuali Aktif, dan tidak bisa dinonaktifkan selama masih punya antrean aktif. Hanya akun **Aktif** yang bisa masuk.
- **Kapster berhalangan di hari H.** Booking hari ini yang kapsternya menjadi Libur ditandai merah di dashboard kasir
  (tombol Mulai ditahan sampai kapster diganti) dan muncul sebagai banner di Booking Saya. Kasir atau pelanggan
  dapat memindahkannya ke kapster lain yang kosong di jam yang sama; pelanggan juga dapat membatalkan booking itu.
  Tidak ada pindah jam. Admin mendapat peringatan saat mengubah kapster yang masih punya antrean hari ini.
- **Pembaruan otomatis (polling)**, tanpa refresh: dashboard kasir 3 detik, form booking 4 detik, Booking Saya 8 detik.
  Berhenti saat tab tidak terlihat.
- **Riwayat kasir per hari**: satu halaman = satu hari, tabel dapat di-scroll, ada pindah halaman dan loncat tanggal.
- **Dashboard owner**: filter 7 hari, 30 hari, atau bulanan; panah untuk melihat periode sebelumnya; garis pembanding
  di grafik harian; layanan terlaris (pie), pendapatan layanan vs produk, produk terlaris, kinerja barber,
  dan stok semua produk dengan status Aman / Menipis (5 atau kurang) / Habis.
- Tetap dipertahankan: upload gambar (JPG/PNG/WEBP maks. 2 MB), harga dengan pemisah ribuan otomatis, pembayaran dengan
  produk tambahan dan stok atomik, struk cetak, zona waktu WIB.

## Struktur
```
app/Http/Controllers   Auth, Katalog, Booking, Kasir, Admin, Owner
app/Http/Middleware    CekRole  (contoh: middleware "role:kasir")
app/Models             User, Kapster, Layanan, Produk, Transaksi, TransaksiProduk
app/Services           JadwalService (bentrok jadwal), PenggantiKapster (kapster berhalangan), UploadGambar
app/Support            Jam (slot 30 menit), helpers (rupiah, tanggal_id, ...)
database/migrations    skema; file bernama "2026_12_22_*" mengubah tabel yang sudah ada
database/seeders       data demo
public/js/live-poll.js pembaruan otomatis (polling)
resources/views        layouts/app (navbar dan sidebar), auth, customer, kasir, admin, owner, partials
routes/web.php         seluruh route
```

## Berbagi kode ke kelompok
Gunakan **Git (repositori privat di GitHub)**, jangan mengirim zip: `.gitignore` sudah mengecualikan `vendor` dan `.env`,
sehingga ukurannya kecil dan rahasia (`APP_KEY`) tidak ikut terkirim.

```bat
git init
git add .
git commit -m "Checkpoint Barbershop"
:: buat repositori privat di GitHub, tambahkan teman sebagai kolaborator, lalu:
git remote add origin <URL-repositori>
git push -u origin main
```

Teman cukup `git clone <URL-repositori>`, lalu ikuti bagian **Instalasi** di atas. Perbarui dengan `git pull`.
Catatan: isi database ada di komputer masing-masing; `php artisan migrate --seed` memberi data demo yang sama.
Gambar yang diunggah lewat admin tersimpan di `public/uploads` komputer itu saja.

## Kendala umum
- **"Your Composer dependencies require a PHP version >= 8.2"**: versi PHP terlalu lama. Pasang PHP 8.2+ (atau XAMPP terbaru).
- **"Unknown database"**: buat database `db_checkpoint_barber` di phpMyAdmin lebih dulu, lalu jalankan `php artisan migrate --seed`.
- **"No application encryption key"**: jalankan `php artisan key:generate`.
- Halaman daftar folder atau 404 di `localhost`: jalankan `php artisan serve` dan buka `http://127.0.0.1:8000`.
- `composer install` meminta ekstensi zip: di `C:\xampp\php\php.ini` hapus tanda `;` pada `extension=zip`.
- Halaman **419 Page Expired**: muat ulang halaman (token CSRF kedaluwarsa) atau hapus cookie `localhost`.
- Mengubah `.env` tidak berefek: jalankan `php artisan config:clear`. Tampilan tidak berubah: `php artisan view:clear`.
- Port 8000 terpakai: `php artisan serve --port=8080`.
- Batas percobaan login nonaktif, dan kotak "Ingat saya" tidak berfungsi (sama seperti aplikasi lama).
