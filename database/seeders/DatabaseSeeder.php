<?php

namespace Database\Seeders;

use App\Models\Kapster;
use App\Models\Layanan;
use App\Models\Produk;
use App\Models\Transaksi;
use App\Models\TransaksiProduk;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data demo (sama dengan db_checkpoint_barber.sql). Tanggal transaksi relatif terhadap hari ini.
 * Akun demo:  admin@checkpoint.id / admin123   owner@checkpoint.id / owner123
 *             kasir@checkpoint.id / kasir123   customer@example.com / customer123
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $akun = [
            [1, 'Admin Checkpoint', 'admin@checkpoint.id', '081200000010', 'admin123', 'admin'],
            [2, 'Owner Checkpoint', 'owner@checkpoint.id', '081200000020', 'owner123', 'owner'],
            [3, 'Kasir Checkpoint', 'kasir@checkpoint.id', '081200000030', 'kasir123', 'kasir'],
            [4, 'Pelanggan Demo', 'customer@example.com', '081200000001', 'customer123', 'customer'],
        ];
        foreach ($akun as [$id, $nama, $email, $hp, $pw, $role]) {
            $u = new User(['nama' => $nama, 'email' => $email, 'no_hp' => $hp, 'password' => $pw, 'role' => $role, 'status' => 'Aktif']);
            $u->id = $id;
            $u->save();
        }

        foreach ([
            ['KPS-001', 'Rizky Ramadhan', 'Fade & Skin Fade'],
            ['KPS-002', 'Fajar Nugraha', 'Potong Klasik'],
            ['KPS-003', 'Dimas Saputra', 'Potong Rambut Anak & Styling'],
        ] as [$id, $nama, $spes]) {
            Kapster::create(['id' => $id, 'nama' => $nama, 'spesialisasi' => $spes, 'status' => 'Aktif']);
        }

        foreach ([
            ['LYN-071', 'Basic Haircut', 'Potong rambut', 'PILIHAN KLASIK', 30, 'Potongan rapi sesuai karaktermu, termasuk styling untuk sentuhan akhir.', 35000, 'https://images.unsplash.com/photo-1599351431202-1e0f0137899a?auto=format&fit=crop&w=800&q=80'],
            ['LYN-072', 'Premium Haircut', 'Potong rambut', 'DETAIL PRESISI', 45, 'Potongan dengan gradasi skin fade yang halus dan detail presisi untuk tampilan lebih fresh.', 45000, 'https://images.unsplash.com/photo-1622286342621-4bd786c2447c?auto=format&fit=crop&w=800&q=80'],
            ['LYN-073', 'Spesial Haircut', 'Paket grooming', 'PAKET LENGKAP', 60, 'Paket lengkap potong rambut dan rapikan janggut untuk penampilan yang menyeluruh.', 60000, 'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?auto=format&fit=crop&w=800&q=80'],
        ] as [$id, $nama, $kat, $badge, $dur, $desk, $harga, $gbr]) {
            Layanan::create(['id' => $id, 'nama' => $nama, 'kategori' => $kat, 'badge' => $badge, 'durasi' => $dur, 'deskripsi' => $desk, 'harga' => $harga, 'gambar' => $gbr]);
        }

        // Stok awal 15 dikurangi produk yang terjual pada data demo transaksi di bawah
        $p = new Produk(['nama' => 'Pomade', 'harga' => 55000, 'stok' => 13, 'gambar' => 'https://images.unsplash.com/photo-1621607512214-68297480165e?auto=format&fit=crop&w=600&q=80']);
        $p->id = 1;
        $p->save();
        $p = new Produk(['nama' => 'Hairtonic', 'harga' => 45000, 'stok' => 14, 'gambar' => 'https://images.unsplash.com/photo-1608248597279-f99d160bfcbc?auto=format&fit=crop&w=600&q=80']);
        $p->id = 2;
        $p->save();

        // [id, offsetHari, tipe, userId, nama, wa, layanan, kapster, mulai, selesai, catatan, total, statusLayanan, statusBayar]
        $rows = [
            [1, -6, 'Walk-in', null, 'Andi Pratama', '081234567890', 'LYN-071', 'KPS-001', '10.00', '10.30', null, 35000, 'Selesai', 'Lunas'],
            [2, -6, 'Booking', 4, 'Pelanggan Demo', '081200000001', 'LYN-072', 'KPS-002', '11.00', '11.45', 'Fade tipis di samping', 100000, 'Selesai', 'Lunas'],
            [3, -5, 'Walk-in', null, 'Rafi Maulana', '081299887766', 'LYN-073', 'KPS-001', '13.00', '14.00', null, 60000, 'Selesai', 'Lunas'],
            [4, -4, 'Walk-in', null, 'Dimas Permana', '081344556677', 'LYN-071', 'KPS-003', '09.30', '10.00', null, 80000, 'Selesai', 'Lunas'],
            [5, -3, 'Booking', 4, 'Pelanggan Demo', '081200000001', 'LYN-073', 'KPS-002', '15.00', '16.00', null, 60000, 'Selesai', 'Lunas'],
            [6, -3, 'Walk-in', null, 'Ilham Saputra', '081566778899', 'LYN-072', 'KPS-001', '16.00', '16.45', null, 45000, 'Selesai', 'Lunas'],
            [7, -2, 'Walk-in', null, 'Bayu Firmansyah', '081311223344', 'LYN-071', 'KPS-002', '10.00', '10.30', null, 35000, 'Selesai', 'Lunas'],
            [8, -2, 'Booking', 4, 'Pelanggan Demo', '081200000001', 'LYN-071', 'KPS-003', '14.00', '14.30', null, 90000, 'Selesai', 'Lunas'],
            [9, -1, 'Walk-in', null, 'Rendi Hidayat', '081355667788', 'LYN-072', 'KPS-001', '11.00', '11.45', null, 45000, 'Selesai', 'Lunas'],
            [10, -1, 'Walk-in', null, 'Fikri Ramdani', '081377889900', 'LYN-073', 'KPS-003', '13.00', '14.00', null, 60000, 'Selesai', 'Lunas'],
            [11, -1, 'Booking', 4, 'Pelanggan Demo', '081200000001', 'LYN-071', 'KPS-002', '17.00', '17.30', 'Tidak jadi datang', 35000, 'Dibatalkan', 'Menunggu'],
            [12, 0, 'Walk-in', null, 'Galih Prasetyo', '081322334455', 'LYN-071', 'KPS-001', '09.00', '09.30', null, 35000, 'Selesai', 'Lunas'],
            [13, 0, 'Booking', 4, 'Pelanggan Demo', '081200000001', 'LYN-072', 'KPS-002', '20.00', '20.45', 'Mohon rapikan sisi samping', 45000, 'Menunggu', 'Menunggu'],
            [14, 1, 'Booking', 4, 'Pelanggan Demo', '081200000001', 'LYN-071', 'KPS-003', '10.00', '10.30', null, 35000, 'Menunggu', 'Menunggu'],
        ];
        foreach ($rows as [$id, $off, $tipe, $uid, $nama, $wa, $lay, $kap, $mulai, $selesai, $cat, $total, $stLay, $stBayar]) {
            $ts = strtotime(($off >= 0 ? '+' : '').$off.' days');
            $t = new Transaksi([
                'kode_trx' => '#TRX'.date('ymd', $ts).(100 + $id),
                'user_id' => $uid, 'tipe_kunjungan' => $tipe, 'nama_pelanggan' => $nama, 'no_wa' => $wa,
                'layanan_id' => $lay, 'kapster_id' => $kap, 'tanggal' => date('Y-m-d', $ts),
                'jam_mulai' => $mulai, 'jam_selesai' => $selesai, 'catatan' => $cat, 'total_bayar' => $total,
                'metode_bayar' => 'Tunai', 'status_layanan' => $stLay, 'status_bayar' => $stBayar,
            ]);
            $t->id = $id;
            $t->created_at = date('Y-m-d H:i:s', min($ts, time()));
            $t->save();
        }

        foreach ([
            [1, 2, 1, 'Pomade', 1, 55000],
            [2, 4, 2, 'Hairtonic', 1, 45000],
            [3, 8, 1, 'Pomade', 1, 55000],
        ] as [$id, $trx, $pid, $nama, $qty, $harga]) {
            $tp = new TransaksiProduk(['transaksi_id' => $trx, 'produk_id' => $pid, 'nama_produk' => $nama, 'qty' => $qty, 'harga_satuan' => $harga, 'subtotal' => $qty * $harga]);
            $tp->id = $id;
            $tp->save();
        }
    }
}
