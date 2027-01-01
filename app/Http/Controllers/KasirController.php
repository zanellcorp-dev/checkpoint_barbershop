<?php

namespace App\Http\Controllers;

use App\Models\Kapster;
use App\Models\Layanan;
use App\Models\Produk;
use App\Models\Transaksi;
use App\Models\TransaksiProduk;
use App\Services\JadwalService;
use App\Services\PenggantiKapster;
use App\Support\Jam;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KasirController extends Controller
{
    public function dashboard()
    {
        $total_pendapatan = Transaksi::where('status_bayar', 'Lunas')->sum('total_bayar');
        $kas_hari_ini = Transaksi::where('status_bayar', 'Lunas')->where('tanggal', date('Y-m-d'))->sum('total_bayar');
        $trx_selesai = Transaksi::where('status_bayar', 'Lunas')->count();
        $antrean_menunggu = Transaksi::where('status_layanan', 'Menunggu')->count();

        $antrean_aktif = Transaksi::with(['layanan', 'kapster'])
            ->whereIn('status_layanan', ['Menunggu', 'Sedang Dilayani'])
            ->orderBy('tanggal')->orderBy('jam_mulai')->get();

        $transaksi_terakhir = Transaksi::with(['layanan', 'kapster'])->orderByDesc('id')->limit(10)->get();

        $layanan_list = Layanan::aktif()->get();
        $kapster_list = Kapster::where('status', 'Aktif')->get();
        $produk_list = Produk::where('stok', '>', 0)->orderBy('id')->get();

        // Produk tambahan per transaksi (untuk struk)
        $produk_trx = [];
        foreach (TransaksiProduk::whereIn('transaksi_id', $transaksi_terakhir->pluck('id'))->orderBy('id')->get() as $tp) {
            $produk_trx[$tp->transaksi_id][] = ['nama' => $tp->nama_produk, 'qty' => (int) $tp->qty, 'subtotal' => rupiah($tp->subtotal)];
        }

        // Jadwal aktif hari ini per kapster (booking + walk-in) untuk mengunci kapster yang sibuk
        $jadwal_aktif = [];
        $hariIni = Transaksi::where('tanggal', date('Y-m-d'))
            ->whereIn('status_layanan', ['Menunggu', 'Sedang Dilayani'])->get();
        foreach ($hariIni as $jr) {
            $s = Jam::keMenit($jr->jam_mulai);
            $e = ! empty($jr->jam_selesai) ? Jam::keMenit($jr->jam_selesai) : ($s + 30);
            $jadwal_aktif[(string) $jr->kapster_id][] = [
                'start' => $s, 'end' => $e, 'jam_mulai' => $jr->jam_mulai, 'jam_selesai' => Jam::dariMenit($e),
                'status' => $jr->status_layanan, 'tipe' => $jr->tipe_kunjungan,
            ];
        }

        $slot_acuan = Jam::snap30(Jam::sekarangMenit());
        $slotAcuanMenit = Jam::keMenit($slot_acuan);

        $walkin_per_kapster = [];
        foreach ($kapster_list as $k) {
            $intervals = $jadwal_aktif[(string) $k->id] ?? [];
            $terkunci = false;
            $alasan = '';
            foreach ($intervals as $iv) {
                if ($iv['status'] === 'Sedang Dilayani') {
                    $terkunci = true;
                    $alasan = "Melayani s/d {$iv['jam_selesai']} WIB";
                    break;
                }
                if ($slotAcuanMenit < $iv['end'] && ($slotAcuanMenit + 30) > $iv['start']) {
                    $terkunci = true;
                    $alasan = "{$iv['tipe']} {$iv['jam_mulai']}–{$iv['jam_selesai']} WIB";
                    break;
                }
            }

            $slotKosong = null;
            foreach (Jam::SLOT as $sl) {
                $m = Jam::keMenit($sl);
                if ($m < $slotAcuanMenit) {
                    continue;
                }
                $bentrok = false;
                foreach ($intervals as $iv) {
                    if ($m < $iv['end'] && ($m + 30) > $iv['start']) {
                        $bentrok = true;
                        break;
                    }
                }
                if (! $bentrok) {
                    $slotKosong = $sl;
                    break;
                }
            }

            $walkin_per_kapster[] = [
                'id' => $k->id,
                'kapster' => $k->nama,
                'items' => Transaksi::where('kapster_id', $k->id)->where('tipe_kunjungan', 'Walk-in')
                    ->where('status_layanan', 'Menunggu')->orderBy('id')->limit(3)->get(),
                'terkunci' => $terkunci,
                'alasan_kunci' => $alasan,
                'slot_kosong' => $slotKosong,
                'intervals' => $intervals,
            ];
        }

        // Antrean hari ini yang kapsternya libur/nonaktif: daftar kapster pengganti yang kosong di jam itu
        $pengganti = [];
        foreach ($antrean_aktif as $tb) {
            if (PenggantiKapster::terdampak($tb)) {
                $pengganti[$tb->id] = PenggantiKapster::kandidat($tb);
            }
        }

        return view('kasir.dashboard', compact(
            'total_pendapatan', 'kas_hari_ini', 'trx_selesai', 'antrean_menunggu', 'antrean_aktif',
            'transaksi_terakhir', 'layanan_list', 'produk_list', 'produk_trx', 'walkin_per_kapster', 'slot_acuan', 'pengganti'
        ));
    }

    public function mulai(Request $request, $id)
    {
        $trx = Transaksi::find($id);
        if (! $trx) {
            return $this->gagal('Transaksi tidak ditemukan.');
        }
        if ($trx->status_layanan !== 'Menunggu') {
            return $this->gagal('Transaksi ini sudah tidak berstatus Menunggu.');
        }
        if ($trx->kapster && $trx->kapster->status !== 'Aktif') {
            return $this->gagal('Kapster '.$trx->kapster->nama.' sedang '.strtolower($trx->kapster->status).'. Ganti kapster antrean ini terlebih dahulu.');
        }
        if (! $trx->statusMulaiLayanan()[0]) {
            return $this->gagal('Booking ini belum bisa dimulai. Tombol terbuka '.Jam::TOLERANSI_MULAI_MENIT.' menit sebelum jam booking ('.date('d M Y', strtotime($trx->tanggal)).', '.$trx->jam_mulai.' WIB).');
        }
        if (! empty($trx->kapster_id)
            && Transaksi::where('kapster_id', $trx->kapster_id)->where('status_layanan', 'Sedang Dilayani')->where('id', '!=', $trx->id)->exists()) {
            return $this->gagal('Kapster tersebut sedang melayani pelanggan lain dan belum selesai.');
        }

        Transaksi::where('id', $trx->id)->update(['status_layanan' => 'Sedang Dilayani']);

        return $this->sukses('Status antrean diubah menjadi Sedang Dilayani.');
    }

    public function gantiKapster(Request $request, $id)
    {
        $kapsterId = (string) $request->input('kapster_id');
        $galat = $kapsterId === '' ? 'Pilih kapster pengganti terlebih dahulu.' : PenggantiKapster::ganti($id, $kapsterId);
        if ($galat) {
            return $this->gagal($galat);
        }

        return $this->sukses('Antrean dipindahkan ke kapster '.Kapster::where('id', $kapsterId)->value('nama').'.');
    }

    public function batalkan(Request $request, $id)
    {
        $trx = Transaksi::find($id);
        if (! $trx) {
            return $this->gagal('Transaksi tidak ditemukan.');
        }
        if ($trx->status_layanan !== 'Menunggu') {
            return $this->gagal('Hanya antrean berstatus Menunggu yang bisa dibatalkan.');
        }
        Transaksi::where('id', $trx->id)->where('status_layanan', 'Menunggu')->update(['status_layanan' => 'Dibatalkan']);

        return $this->sukses('Antrean dibatalkan (pelanggan tidak datang / batal).');
    }

    public function selesaikan(Request $request, $id)
    {
        $produkId = (int) $request->input('produk_id', 0);
        $qty = max(1, (int) $request->input('qty_produk', 1));

        $trx = Transaksi::find($id);
        if (! $trx) {
            return $this->gagal('Transaksi tidak ditemukan.');
        }
        if (in_array($trx->status_layanan, ['Selesai', 'Dibatalkan'], true)) {
            return $this->gagal('Transaksi ini sudah selesai atau dibatalkan.');
        }
        if ($trx->status_layanan !== 'Sedang Dilayani') {
            return $this->gagal('Layanan harus dimulai (Sedang Dilayani) sebelum dibayar.');
        }

        $prod = null;
        if ($produkId > 0) {
            $prod = Produk::find($produkId);
            if (! $prod) {
                return $this->gagal('Produk tidak ditemukan.');
            }
            if ((int) $prod->stok < $qty) {
                return $this->gagal('Stok '.$prod->nama.' tidak mencukupi (tersedia: '.(int) $prod->stok.', diminta: '.$qty.').');
            }
        }

        $tambahan = 0;
        try {
            DB::transaction(function () use ($prod, $produkId, $qty, $trx, &$tambahan) {
                if ($prod) {
                    $aff = Produk::where('id', $produkId)->where('stok', '>=', $qty)->decrement('stok', $qty);
                    if ($aff === 0) {
                        throw new \RuntimeException('Stok produk berubah dan tidak mencukupi.');
                    }
                    $subtotal = (int) $prod->harga * $qty;
                    $baris = TransaksiProduk::where('transaksi_id', $trx->id)->where('produk_id', $produkId)->lockForUpdate()->first();
                    if ($baris) {
                        $baris->qty += $qty;
                        $baris->subtotal += $subtotal;
                        $baris->save();
                    } else {
                        TransaksiProduk::create([
                            'transaksi_id' => $trx->id, 'produk_id' => $produkId, 'nama_produk' => $prod->nama,
                            'qty' => $qty, 'harga_satuan' => (int) $prod->harga, 'subtotal' => $subtotal,
                        ]);
                    }
                    $tambahan = $subtotal;
                }
                $aff = Transaksi::where('id', $trx->id)->where('status_layanan', 'Sedang Dilayani')->update([
                    'status_layanan' => 'Selesai', 'status_bayar' => 'Lunas',
                    'total_bayar' => DB::raw('total_bayar + '.(int) $tambahan),
                ]);
                if ($aff === 0) {
                    throw new \RuntimeException('Transaksi sudah diselesaikan sebelumnya.');
                }
            });
        } catch (\Throwable $e) {
            return $this->gagal($e->getMessage());
        }

        return $this->sukses($tambahan > 0
            ? 'Layanan selesai, produk ditambahkan ('.rupiah($tambahan).'), dan pembayaran tunai dicatat.'
            : 'Layanan selesai dan pembayaran tunai berhasil dicatat.');
    }

    public function walkin(Request $request)
    {
        $nama = trim((string) $request->input('nama_pelanggan'));
        if ($nama === '') {
            $nama = 'Walk-In';
        }
        $noWaRaw = trim((string) $request->input('no_wa'));
        $noWa = preg_replace('/[^0-9]/', '', $noWaRaw);
        $layananId = (string) $request->input('layanan_id');
        $kapsterId = (string) $request->input('kapster_id');

        $layanan = Layanan::aktif()->find($layananId);
        $kapsterAktif = Kapster::where('id', $kapsterId)->where('status', 'Aktif')->exists();

        if (! $layanan || ! $kapsterAktif) {
            return $this->gagal('Layanan atau kapster tidak valid.');
        }
        if (mb_strlen($nama) > 100) {
            return $this->gagal('Nama pelanggan maksimal 100 karakter.');
        }
        if ($noWaRaw !== '' && ($noWaRaw !== $noWa || strlen($noWa) > 15)) {
            return $this->gagal('Nomor WhatsApp hanya boleh berisi angka (0-9) maksimal 15 digit.');
        }
        // Penerimaan pelanggan walk-in ditutup pukul 20.30; yang sudah masuk antrean tetap dilayani
        if (Jam::sekarangMenit() > Jam::BATAS_TERIMA_MENIT) {
            return $this->gagal('Penerimaan pelanggan sudah ditutup (batas 20.30 WIB). Pelanggan walk-in tidak dapat ditambahkan lagi.');
        }

        $slotSekarang = Jam::snap30();
        $jamInput = (string) $request->input('jam_kedatangan');
        $jam = in_array($jamInput, Jam::SLOT, true) ? $jamInput : $slotSekarang;
        $mulai = Jam::keMenit($jam);
        $selesai = $mulai + (int) $layanan->durasi;
        $jamSelesai = Jam::dariMenit($selesai);

        if ($mulai < Jam::keMenit($slotSekarang)) {
            return $this->gagal("Jam kedatangan sudah lewat. Pilih jam {$slotSekarang} WIB atau setelahnya.");
        }

        // Kunci baris kapster (sama seperti booking online) agar walk-in dan booking bersamaan tidak sama-sama lolos
        try {
            $error = DB::transaction(function () use ($kapsterId, $mulai, $selesai, $jam, $jamSelesai, $nama, $noWa, $layananId, $layanan) {
                Kapster::where('id', $kapsterId)->lockForUpdate()->first();

                if (Transaksi::where('kapster_id', $kapsterId)->where('status_layanan', 'Sedang Dilayani')->exists()) {
                    return 'Kapster tersebut sedang melayani pelanggan lain. Tunggu sampai selesai sebelum menambah walk-in.';
                }
                if (JadwalService::bentrok($kapsterId, date('Y-m-d'), $mulai, $selesai)) {
                    return "Kapster terkunci pada jam {$jam}–{$jamSelesai} WIB karena bentrok dengan jadwal/antrean aktif.";
                }

                Transaksi::create([
                    'kode_trx' => Transaksi::buatKode(), 'user_id' => null, 'tipe_kunjungan' => 'Walk-in',
                    'nama_pelanggan' => $nama, 'no_wa' => $noWa !== '' ? $noWa : null,
                    'layanan_id' => $layananId, 'kapster_id' => $kapsterId, 'tanggal' => date('Y-m-d'),
                    'jam_mulai' => $jam, 'jam_selesai' => $jamSelesai, 'total_bayar' => $layanan->harga,
                    'status_layanan' => 'Menunggu', 'status_bayar' => 'Menunggu',
                ]);

                return null;
            });
        } catch (\Throwable $e) {
            report($e);

            return $this->gagal('Gagal menyimpan walk-in. Silakan coba lagi.');
        }
        if ($error) {
            return $this->gagal($error);
        }

        return $this->sukses("Pelanggan walk-in berhasil ditambahkan ke antrean ({$jam}–{$jamSelesai} WIB).");
    }

    // Satu halaman = satu hari. Halaman 1 = hari terbaru, halaman berikutnya = hari-hari sebelumnya.
    public function riwayat(Request $request)
    {
        $hari_trx = Transaksi::select('tanggal')->distinct()->orderByDesc('tanggal')->pluck('tanggal')->all();
        $hal_trx = min(max(1, (int) $request->query('hari')), max(1, count($hari_trx)));
        $tgl_trx = $hari_trx[$hal_trx - 1] ?? null;

        $semua_transaksi = $tgl_trx
            ? Transaksi::with(['layanan', 'kapster'])->where('tanggal', $tgl_trx)->orderByDesc('jam_mulai')->orderByDesc('id')->get()
            : collect();
        $produk_per_trx = TransaksiProduk::whereIn('transaksi_id', $semua_transaksi->pluck('id'))->orderBy('id')->get()->groupBy('transaksi_id');
        $ringkas_trx = [
            'jumlah' => $semua_transaksi->count(),
            'lunas' => (int) $semua_transaksi->where('status_bayar', 'Lunas')->sum('total_bayar'),
        ];

        // Riwayat pembelian produk (dicatat saat pembayaran di kasir), juga per hari
        $dasar_produk = fn () => TransaksiProduk::join('transaksi as t', 't.id', '=', 'transaksi_produk.transaksi_id');
        $hari_produk = $dasar_produk()->select('t.tanggal')->distinct()->orderByDesc('t.tanggal')->pluck('tanggal')->all();
        $hal_produk = min(max(1, (int) $request->query('hari_produk')), max(1, count($hari_produk)));
        $tgl_produk = $hari_produk[$hal_produk - 1] ?? null;

        $riwayat_produk = $tgl_produk
            ? $dasar_produk()->where('t.tanggal', $tgl_produk)
                ->select('transaksi_produk.*', 't.kode_trx', 't.tanggal', 't.jam_mulai', 't.nama_pelanggan', 't.no_wa')
                ->orderByDesc('t.jam_mulai')->orderByDesc('t.id')->orderBy('transaksi_produk.id')->get()
            : collect();
        $total_item_produk = (int) $riwayat_produk->sum('qty');
        $total_nilai_produk = (int) $riwayat_produk->sum('subtotal');

        return view('kasir.riwayat', compact(
            'hari_trx', 'hal_trx', 'tgl_trx', 'semua_transaksi', 'produk_per_trx', 'ringkas_trx',
            'hari_produk', 'hal_produk', 'tgl_produk', 'riwayat_produk', 'total_item_produk', 'total_nilai_produk'
        ));
    }

    public function stok()
    {
        return view('kasir.stok', ['produk_list' => Produk::orderBy('id')->get()]);
    }

    private function sukses(string $pesan)
    {
        return redirect()->route('kasir.dashboard')->with('msg', $pesan);
    }

    private function gagal(string $pesan)
    {
        return redirect()->route('kasir.dashboard')->with('error', $pesan);
    }
}
