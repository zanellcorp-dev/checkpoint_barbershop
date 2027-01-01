<?php

namespace App\Http\Controllers;

use App\Models\Kapster;
use App\Models\Layanan;
use App\Models\Transaksi;
use App\Models\TransaksiProduk;
use App\Services\JadwalService;
use App\Services\PenggantiKapster;
use App\Support\Jam;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    private const HARI = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

    /** Hari ini + 6 hari ke depan */
    private function daftarTanggal(): array
    {
        $out = [];
        for ($i = 0; $i < 7; $i++) {
            $ts = strtotime("+$i days");
            $out[] = ['tgl' => date('Y-m-d', $ts), 'hari' => self::HARI[(int) date('w', $ts)], 'num' => date('d', $ts)];
        }

        return $out;
    }

    public function form(Request $request)
    {
        $layanan = Layanan::aktif()->find($request->query('layanan') ?: 'LYN-071') ?? Layanan::aktif()->first();
        if (! $layanan) {
            return redirect()->route('katalog');
        }

        $kapster_list = Kapster::where('status', 'Aktif')->get();
        $nama_layanan_tampil = $layanan->nama;
        $daftar_tanggal = $this->daftarTanggal();

        $tanggal_pilih = (string) ($request->query('tanggal') ?: $daftar_tanggal[0]['tgl']);
        $jam_pilih = (string) ($request->query('jam') ?: '10.00');
        $kapster_pilih = (string) ($request->query('kapster') ?: ($kapster_list->first()->id ?? ''));

        // Status tiap slot: 'lewat', 'penuh' (bentrok rentang durasi layanan) atau 'ok'
        $booked = Transaksi::where('tanggal', $tanggal_pilih)
            ->whereNotIn('status_layanan', ['Selesai', 'Dibatalkan'])
            ->get(['jam_mulai', 'jam_selesai', 'kapster_id']);
        $durasi = max(1, (int) ($layanan->durasi ?? 30));
        $sekarang = Jam::sekarangMenit();
        $jam_status = [];
        foreach (Jam::SLOT as $j) {
            $lewat = $tanggal_pilih === date('Y-m-d') && Jam::keMenit($j) <= $sekarang;
            $penuh = false;
            if (! $lewat) {
                $st = Jam::keMenit($j);
                $en = $st + $durasi;
                foreach ($booked as $br) {
                    if ((string) $br->kapster_id !== $kapster_pilih) {
                        continue;
                    }
                    $so = Jam::keMenit($br->jam_mulai);
                    $eo = ! empty($br->jam_selesai) ? Jam::keMenit($br->jam_selesai) : ($so + 30);
                    if ($st < $eo && $en > $so) {
                        $penuh = true;
                        break;
                    }
                }
            }
            $jam_status[$j] = $lewat ? 'lewat' : ($penuh ? 'penuh' : 'ok');
        }
        $jam_tersedia = Jam::SLOT;

        return view('customer.booking', compact(
            'layanan', 'kapster_list', 'nama_layanan_tampil', 'daftar_tanggal',
            'tanggal_pilih', 'jam_pilih', 'kapster_pilih', 'jam_tersedia', 'jam_status'
        ));
    }

    public function store(Request $request)
    {
        $nama = trim((string) $request->input('nama_pelanggan'));
        $noWaRaw = trim((string) $request->input('no_wa'));
        $noWa = preg_replace('/[^0-9]/', '', $noWaRaw);
        $catatan = trim((string) $request->input('catatan'));
        $tgl = (string) $request->input('tanggal');
        $jam = (string) $request->input('jam_mulai');
        $kapsterId = (string) $request->input('kapster_id');
        $layananId = (string) $request->input('layanan_id');
        $userId = $request->user()->id;

        $layanan = Layanan::aktif()->find($layananId);
        $durasi = (int) ($layanan->durasi ?? 30);
        $kapsterValid = Kapster::where('id', $kapsterId)->where('status', 'Aktif')->exists();

        $mulai = Jam::keMenit($jam);
        $selesai = $mulai + max(1, $durasi);

        $tglValid = in_array($tgl, array_column($this->daftarTanggal(), 'tgl'), true);
        $jamValid = in_array($jam, Jam::SLOT, true);
        $sudahLewat = $tglValid && $tgl === date('Y-m-d') && $mulai <= Jam::sekarangMenit();

        $error = null;
        if ($nama === '' || mb_strlen($nama) > 100) {
            $error = 'Nama lengkap wajib diisi (maksimal 100 karakter).';
        } elseif ($noWaRaw !== $noWa || $noWa === '' || strlen($noWa) > 15) {
            $error = 'Nomor WhatsApp wajib diisi, hanya angka (0-9), dan maksimal 15 digit.';
        } elseif (! $layanan) {
            $error = 'Layanan tidak ditemukan.';
        } elseif (! $kapsterValid) {
            $error = 'Kapster tidak ditemukan atau sedang tidak aktif.';
        } elseif (! $tglValid || ! $jamValid) {
            $error = 'Tanggal atau jam yang dipilih tidak valid.';
        } elseif ($sudahLewat) {
            $error = 'Jam yang dipilih sudah lewat. Silakan pilih jam lain.';
        } else {
            $jamSelesai = date('H.i', strtotime(str_replace('.', ':', $jam)) + ($durasi * 60));
            try {
                $error = DB::transaction(function () use ($kapsterId, $tgl, $jam, $mulai, $selesai, $userId, $nama, $noWa, $layananId, $jamSelesai, $catatan, $layanan) {
                    // Kunci baris kapster supaya dua booking bersamaan tidak bisa sama-sama lolos
                    Kapster::where('id', $kapsterId)->lockForUpdate()->first();

                    if (JadwalService::bentrok($kapsterId, $tgl, $mulai, $selesai)) {
                        // Siapa yang lebih dulu menekan Booking Sekarang yang mendapat slot; yang kedua ditolak,
                        // apa pun layanan yang dipilih (jam dan kapster yang sama tetap bentrok).
                        $namaKapster = Kapster::where('id', $kapsterId)->value('nama');

                        return 'Booking tidak dapat dilakukan karena kapster '.$namaKapster.' pada '.tanggal_id($tgl).' jam '.$jam
                            .' WIB sudah diambil pelanggan lain. Silakan pilih kapster atau jam yang berbeda.';
                    }
                    $ganda = Transaksi::where('tanggal', $tgl)->where('jam_mulai', $jam)->where('user_id', $userId)
                        ->whereNotIn('status_layanan', ['Selesai', 'Dibatalkan'])->exists();
                    if ($ganda) {
                        return 'Gagal! Anda sudah memiliki jadwal booking aktif pada tanggal dan jam yang sama.';
                    }

                    Transaksi::create([
                        'kode_trx' => Transaksi::buatKode(), 'user_id' => $userId, 'tipe_kunjungan' => 'Booking',
                        'nama_pelanggan' => $nama, 'no_wa' => $noWa, 'layanan_id' => $layananId, 'kapster_id' => $kapsterId,
                        'tanggal' => $tgl, 'jam_mulai' => $jam, 'jam_selesai' => $jamSelesai, 'catatan' => $catatan,
                        'total_bayar' => $layanan->harga,
                    ]);

                    return null;
                });
            } catch (\Throwable $e) {
                report($e);
                $error = 'Gagal menyimpan booking. Silakan coba lagi.';
            }

            if ($error === null) {
                return redirect()->route('riwayat', ['success' => 1]);
            }
        }

        // Kembali ke form dengan pilihan yang sama
        return redirect()->route('booking', [
            'layanan' => $layananId, 'tanggal' => $tgl, 'jam' => $jam, 'kapster' => $kapsterId,
        ])->with('error', $error)->withInput($request->only('nama_pelanggan', 'no_wa', 'catatan'));
    }

    public function riwayat(Request $request)
    {
        $riwayat_list = Transaksi::with(['layanan', 'kapster'])
            ->where('user_id', $request->user()->id)
            ->orderByDesc('id')->get();

        // Produk yang dibeli pelanggan pada tiap transaksinya
        $produk_per_trx = TransaksiProduk::whereIn('transaksi_id', $riwayat_list->pluck('id'))
            ->orderBy('id')->get()->groupBy('transaksi_id');

        // Booking hari ini yang kapsternya berhalangan: tawarkan kapster lain yang kosong di jam yang sama
        $pengganti = [];
        foreach ($riwayat_list as $r) {
            if (PenggantiKapster::terdampak($r)) {
                $pengganti[$r->id] = PenggantiKapster::kandidat($r);
            }
        }

        return view('customer.riwayat', compact('riwayat_list', 'produk_per_trx', 'pengganti'));
    }

    public function gantiKapster(Request $request, $id)
    {
        $kapsterId = (string) $request->input('kapster_id');
        $galat = $kapsterId === '' ? 'Pilih kapster pengganti terlebih dahulu.' : PenggantiKapster::ganti($id, $kapsterId, $request->user()->id);
        if ($galat) {
            return redirect()->route('riwayat')->with('error', $galat);
        }

        return redirect()->route('riwayat')->with('sukses', 'Booking dipindahkan ke kapster '.Kapster::where('id', $kapsterId)->value('nama').'. Jam dan layanan tetap sama.');
    }

    public function batalkanBerhalangan(Request $request, $id)
    {
        $galat = PenggantiKapster::batalkanOlehPelanggan($id, $request->user()->id);
        if ($galat) {
            return redirect()->route('riwayat')->with('error', $galat);
        }

        return redirect()->route('riwayat')->with('sukses', 'Booking dibatalkan. Kamu bisa membuat booking baru di jam atau kapster lain.');
    }
}
