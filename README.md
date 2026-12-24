# Checkpoint Barbershop — Laravel 12

Migrasi penuh aplikasi PHP native Checkpoint Barbershop ke **Laravel 12**.
Tampilan **tidak diubah**: HTML, kelas Tailwind, teks, dan perilaku halaman sama dengan aplikasi lama
(sudah dibandingkan token per token pada data yang sama; selisihnya hanya URL link, `action` form, token CSRF, dan tombol Keluar).

## Persyaratan
- PHP **8.2+** (Laravel 12 mendukung PHP 8.2 – 8.5). Laravel 13 butuh PHP 8.3, jadi proyek ini memakai Laravel 12.
- [Composer](https://getcomposer.org/Composer-Setup.exe)
- MySQL / MariaDB (XAMPP sudah cukup)

## Instalasi — memakai database yang SUDAH ADA (`db_checkpoint_barber`)
Buka terminal / CMD di folder proyek ini, lalu:

```bat
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

Buka http://127.0.0.1:8000

- Nyalakan **MySQL** di XAMPP lebih dulu. Pengaturan koneksi ada di `.env` (`DB_DATABASE=db_checkpoint_barber`, user `root`, tanpa password).
- `php artisan migrate` **tidak mengubah data Anda**: tabel yang sudah ada dilewati, hanya dibuat tabel `migrations` (pencatat).
- Kata sandi lama (bcrypt) tetap berlaku, akun yang ada bisa langsung login.
- Gambar yang pernah diunggah: salin isi folder `uploads\` aplikasi lama ke `public\uploads\`.

## Instalasi — database baru + data demo
Buat database kosong `db_checkpoint_barber` di phpMyAdmin (utf8mb4), lalu pakai langkah di atas
dengan `php artisan migrate --seed` sebagai pengganti `php artisan migrate`.

Akun demo (hanya dari seeder):

| Role | Email | Kata sandi |
|---|---|---|
| Admin | admin@checkpoint.id | admin123 |
| Owner | owner@checkpoint.id | owner123 |
| Kasir | kasir@checkpoint.id | kasir123 |
| Customer | customer@example.com | customer123 |

## Peta URL (lama → baru)

| Aplikasi lama | Laravel | Role |
|---|---|---|
| `index.php` (login/daftar) | `/login` (+ `POST /register`) | semua |
| `customer_katalog.php` | `/katalog` | publik |
| `customer_booking.php` | `/booking` | customer, kasir |
| `customer_riwayat.php` | `/riwayat` | customer |
| `kasir_dashboard.php` | `/kasir` | kasir, admin |
| `kasir_riwayat.php` | `/kasir/riwayat` | kasir, admin |
| `kasir_stok.php` | `/kasir/stok` | kasir, admin |
| `admin_dashboard.php` | `/admin` | admin |
| `owner_dashboard.php` | `/owner` | owner |
| `logout.php` | `POST /logout` (tombol Keluar) | login |

## Struktur
```
app/Http/Controllers   Auth, Katalog, Booking, Kasir, Admin, Owner
app/Http/Middleware    CekRole  (middleware "role:kasir,admin")
app/Models             User, Kapster, Layanan, Produk, Transaksi, TransaksiProduk
app/Services           JadwalService (bentrok jadwal), UploadGambar
app/Support            Jam (slot 30 menit), helpers (rupiah, gambar_url, ...)
database/migrations    skema sama persis dengan SQL lama (aman untuk DB yang sudah ada)
database/seeders       data demo
resources/views        layouts/app (navbar+footer), auth, customer, kasir, admin, owner
routes/web.php         seluruh route
```

## Yang dipertahankan
Aturan slot 30 menit (09.00–20.30), pencegahan jadwal kapster bentrok, tombol "Mulai Dilayani" baru terbuka
15 menit sebelum jam booking, kunci kapster walk-in, pembayaran + produk tambahan dengan stok atomik,
struk cetak, upload gambar (JPG/PNG/WEBP maks. 2 MB), zona waktu WIB, semua pesan validasi.
Batas percobaan login tetap nonaktif, dan kotak "Ingat saya" tetap tidak berfungsi (sama seperti sebelumnya).

## Yang berubah (perilaku, bukan tampilan)
- URL bersih (tabel di atas). Tamu yang membuka halaman terlindungi tetap dikirim ke katalog.
- Semua form memakai token **CSRF**; logout memakai `POST` (sebelumnya link GET).
- Setelah aksi (mulai, bayar, tambah/edit/hapus) halaman di-*redirect* dengan pesan, jadi refresh tidak mengulang aksi.
- Akun yang di-**Nonaktifkan** admin langsung dikeluarkan dari sesi aktifnya.
- Mengedit email kasir dengan email yang sudah dipakai kini menampilkan pesan (sebelumnya error 500).
- Gambar unggahan dipanggil dengan URL absolut sehingga tidak rusak di halaman bertingkat.
- Parameter `redirect` setelah login hanya menerima path internal.

## Kendala umum
- `composer install` meminta ekstensi zip: di `C:\xampp\php\php.ini` hapus tanda `;` pada `extension=zip`.
- Halaman **419 Page Expired**: muat ulang halaman (token CSRF kedaluwarsa) atau hapus cookie `localhost`.
- Mengubah `.env` tidak berefek: jalankan `php artisan config:clear`.
- Port 8000 terpakai: `php artisan serve --port=8080`.
