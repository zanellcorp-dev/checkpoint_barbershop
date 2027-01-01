<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use App\Models\TransaksiProduk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Dashboard owner, satu halaman per topik (menu sidebar):
 * ringkasan, laporan harian, layanan & produk, stok produk, kinerja barber, riwayat transaksi.
 * Logika periode (7 hari / 30 hari / bulan + geser ke belakang) dipakai bersama lewat periode().
 */
class OwnerController extends Controller
{
    // Produk dengan stok sama dengan atau di bawah angka ini dianggap menipis
    private const BATAS_STOK_MENIPIS = 5;

    // ------------------------------------------------------------------ Halaman

    public function ringkasan(Request $request)
    {
        $p = $this->periode($request);
        [$a, $b] = [$p['a'], $p['b']];

        $pendapatan = $this->pendapatanLunas($a, $b);
        $pendapatan_sebelumnya = $this->pendapatanLunas($p['a0'], $p['b0']);
        $selisih = $pendapatan_sebelumnya > 0
            ? (int) round(($pendapatan - $pendapatan_sebelumnya) / $pendapatan_sebelumnya * 100) : null;
        $rata_harian = (int) round($pendapatan / $p['jumlah_hari']);

        $aktivitas_layanan = DB::table('transaksi')->where('status_layanan', '<>', 'Dibatalkan')
            ->whereBetween('tanggal', [$a, $b])->count();

        $grafik = $this->grafikHarian($p, false);
        $stok = $this->ringkasStok();

        return view('owner.dashboard', $this->kepala($p) + $stok + [
            'pendapatan' => $pendapatan,
            'pendapatan_sebelumnya' => $pendapatan_sebelumnya,
            'selisih' => $selisih,
            'rata_harian' => $rata_harian,
            'aktivitas_layanan' => $aktivitas_layanan,
            'grafik_labels' => $grafik['labels'],
            'grafik_nilai' => $grafik['nilai'],
            'puncak' => $grafik['puncak'],
        ]);
    }

    public function harian(Request $request)
    {
        $p = $this->periode($request);
        [$a, $b] = [$p['a'], $p['b']];

        $grafik = $this->grafikHarian($p, true);

        // Tabel per hari: jumlah transaksi lunas, pendapatan layanan, produk, dan total
        $trx = DB::table('transaksi')->where('status_bayar', 'Lunas')->whereBetween('tanggal', [$a, $b])
            ->selectRaw('tanggal, COUNT(*) AS jumlah, COALESCE(SUM(total_bayar),0) AS total')
            ->groupBy('tanggal')->get()->keyBy('tanggal');
        $produk = DB::table('transaksi_produk as tp')
            ->join('transaksi as t', 't.id', '=', 'tp.transaksi_id')
            ->where('t.status_bayar', 'Lunas')->whereBetween('t.tanggal', [$a, $b])
            ->selectRaw('t.tanggal AS tanggal, COALESCE(SUM(tp.subtotal),0) AS sub')
            ->groupBy('t.tanggal')->pluck('sub', 'tanggal');

        $rincian_harian = [];
        $total_rincian = ['jumlah' => 0, 'layanan' => 0, 'produk' => 0, 'total' => 0];
        for ($i = $p['jumlah_hari'] - 1; $i >= 0; $i--) { // terbaru di atas
            $tgl = $p['mulai']->copy()->addDays($i)->toDateString();
            $total = (int) ($trx[$tgl]->total ?? 0);
            $jumlah = (int) ($trx[$tgl]->jumlah ?? 0);
            $prod = min((int) ($produk[$tgl] ?? 0), $total);
            $rincian_harian[] = [
                'tanggal' => $tgl, 'jumlah' => $jumlah, 'layanan' => $total - $prod, 'produk' => $prod, 'total' => $total,
            ];
            $total_rincian['jumlah'] += $jumlah;
            $total_rincian['layanan'] += $total - $prod;
            $total_rincian['produk'] += $prod;
            $total_rincian['total'] += $total;
        }

        return view('owner.harian', $this->kepala($p) + [
            'pendapatan' => $total_rincian['total'],
            'grafik_labels' => $grafik['labels'],
            'grafik_nilai' => $grafik['nilai'],
            'grafik_labels_sebelumnya' => $grafik['labels_sebelumnya'],
            'grafik_nilai_sebelumnya' => $grafik['nilai_sebelumnya'],
            'puncak' => $grafik['puncak'],
            'rincian_harian' => $rincian_harian,
            'total_rincian' => $total_rincian,
        ]);
    }

    public function layanan(Request $request)
    {
        $p = $this->periode($request);
        [$a, $b] = [$p['a'], $p['b']];

        $pendapatan = $this->pendapatanLunas($a, $b);

        // Layanan terlaris (pendapatan layanan = total bayar dikurangi produk tambahan)
        $produkPerTrx = DB::table('transaksi_produk')
            ->selectRaw('transaksi_id, SUM(subtotal) AS sub_produk')->groupBy('transaksi_id');
        $layanan = DB::table('layanan as l')
            ->leftJoin('transaksi as t', function ($j) use ($a, $b) {
                $j->on('l.id', '=', 't.layanan_id')->where('t.status_bayar', '=', 'Lunas')
                    ->whereBetween('t.tanggal', [$a, $b]);
            })
            ->leftJoinSub($produkPerTrx, 'p', 'p.transaksi_id', '=', 't.id')
            ->selectRaw('l.nama AS nama_layanan, COUNT(t.id) AS total_penjualan, COALESCE(SUM(t.total_bayar - COALESCE(p.sub_produk, 0)),0) AS total_pendapatan')
            ->groupBy('l.id', 'l.nama')
            ->having('total_penjualan', '>', 0)
            ->orderByDesc('total_penjualan')
            ->get()->map(fn ($r) => (array) $r);

        $total_penjualan = $layanan->sum('total_penjualan');
        $layanan_terlaris = $layanan->map(function ($r) use ($total_penjualan) {
            $r['persen'] = $total_penjualan > 0 ? round($r['total_penjualan'] / $total_penjualan * 100, 1) : 0;

            return $r;
        })->values();

        // Produk (hanya transaksi lunas pada periode ini)
        $produk_periode = DB::table('transaksi_produk as tp')
            ->join('transaksi as t', 't.id', '=', 'tp.transaksi_id')
            ->where('t.status_bayar', 'Lunas')->whereBetween('t.tanggal', [$a, $b]);
        $pendapatan_produk = min((int) (clone $produk_periode)->sum('tp.subtotal'), $pendapatan);
        $pendapatan_layanan = $pendapatan - $pendapatan_produk;
        $persen_produk = $pendapatan > 0 ? round($pendapatan_produk / $pendapatan * 100, 1) : 0;

        $produk_terlaris = (clone $produk_periode)
            ->selectRaw('tp.nama_produk, SUM(tp.qty) AS total_qty, SUM(tp.subtotal) AS total_pendapatan')
            ->groupBy('tp.nama_produk')->orderByDesc('total_qty')->orderByDesc('total_pendapatan')->limit(5)
            ->get()->map(fn ($r) => (array) $r);

        return view('owner.layanan', $this->kepala($p) + compact(
            'pendapatan', 'layanan_terlaris', 'pendapatan_produk', 'pendapatan_layanan', 'persen_produk', 'produk_terlaris'
        ));
    }

    public function stok()
    {
        $batas_stok = self::BATAS_STOK_MENIPIS;
        $stok_produk = DB::table('produk')->orderBy('stok')->orderBy('nama')
            ->get(['nama', 'harga', 'stok'])->map(fn ($r) => (array) $r);
        $nilai_stok = (int) $stok_produk->sum(fn ($r) => (int) $r['harga'] * (int) $r['stok']);

        return view('owner.stok', $this->ringkasStok() + compact('stok_produk', 'nilai_stok'));
    }

    public function barber(Request $request)
    {
        $p = $this->periode($request);
        [$a, $b] = [$p['a'], $p['b']];

        // Kapster nonaktif tanpa layanan di periode ini disembunyikan
        $kinerja_barber = DB::table('kapster as k')
            ->leftJoin('transaksi as t', function ($j) use ($a, $b) {
                $j->on('k.id', '=', 't.kapster_id')->where('t.status_layanan', '<>', 'Dibatalkan')
                    ->whereBetween('t.tanggal', [$a, $b]);
            })
            ->selectRaw("k.nama AS nama_barber, k.status AS status_kapster, COUNT(t.id) AS total_layanan, COALESCE(SUM(CASE WHEN t.status_bayar = 'Lunas' THEN t.total_bayar ELSE 0 END),0) AS total_pendapatan")
            ->groupBy('k.id', 'k.nama', 'k.status')
            ->havingRaw("k.status <> 'Nonaktif' OR COUNT(t.id) > 0")
            ->orderByDesc('total_pendapatan')
            ->get()->map(fn ($r) => (array) $r);

        return view('owner.barber', $this->kepala($p) + compact('kinerja_barber'));
    }

    /** Riwayat transaksi, hanya-baca (satu halaman = satu hari). Sama dengan riwayat kasir. */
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

        return view('owner.riwayat', compact(
            'hari_trx', 'hal_trx', 'tgl_trx', 'semua_transaksi', 'produk_per_trx', 'ringkas_trx',
            'hari_produk', 'hal_produk', 'tgl_produk', 'riwayat_produk', 'total_item_produk', 'total_nilai_produk'
        ));
    }

    // ------------------------------------------------------------------ Bantuan bersama

    /**
     * Periode laporan: 7 hari, 30 hari, atau bulan berjalan. "geser" = berapa periode ke belakang (0 = terbaru).
     * Mengembalikan tanggal periode ini (a..b) dan pembandingnya (a0..b0) beserta label untuk tampilan.
     */
    private function periode(Request $request): array
    {
        $periode = in_array($request->query('periode'), ['7', '30', 'bulan'], true) ? $request->query('periode') : '7';
        $geser = min(max(0, (int) $request->query('geser')), 240);
        $hariIni = now()->startOfDay();
        $bulanId = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $tglId = fn ($d) => $d->day.' '.mb_substr($bulanId[$d->month - 1], 0, 3).' '.$d->year;

        if ($periode === 'bulan') {
            // Bulan berjalan (1 s/d hari ini); geser >= 1 = bulan penuh yang lalu
            $awalBulan = $hariIni->copy()->startOfMonth()->subMonthsNoOverflow($geser);
            $mulai = $awalBulan->copy();
            $akhir = $geser === 0 ? $hariIni->copy() : $awalBulan->copy()->endOfMonth()->startOfDay();
            $jumlah_hari = (int) $mulai->diffInDays($akhir) + 1;
            // Pembanding: bulan sebelumnya pada rentang tanggal yang sama (tanggal 1 s/d tanggal ke-N)
            $a0c = $awalBulan->copy()->subMonthNoOverflow()->startOfMonth();
            $b0c = $a0c->copy()->addDays($jumlah_hari - 1);
            if ($b0c->gt($a0c->copy()->endOfMonth())) {
                $b0c = $a0c->copy()->endOfMonth()->startOfDay();
            }
            $label_periode = $geser === 0 ? 'Bulan ini' : $bulanId[$mulai->month - 1].' '.$mulai->year;
            $ket_pembanding = 'bulan sebelumnya pada rentang tanggal yang sama';
        } else {
            $n = (int) $periode;
            $akhir = $hariIni->copy()->subDays($geser * $n);
            $mulai = $akhir->copy()->subDays($n - 1);
            $jumlah_hari = $n;
            $a0c = $mulai->copy()->subDays($n);
            $b0c = $mulai->copy()->subDay();
            $label_periode = $geser === 0 ? $n.' hari terakhir' : $n.' hari';
            $ket_pembanding = 'periode sebelumnya yang sama panjang';
        }
        $a = $mulai->toDateString();

        // Mundur hanya bila masih ada transaksi sebelum periode ini
        $tertua = DB::table('transaksi')->min('tanggal');

        return [
            'periode' => $periode, 'geser' => $geser, 'mulai' => $mulai, 'akhir' => $akhir,
            'a0c' => $a0c, 'b0c' => $b0c,
            'a' => $a, 'b' => $akhir->toDateString(), 'a0' => $a0c->toDateString(), 'b0' => $b0c->toDateString(),
            'jumlah_hari' => $jumlah_hari,
            'label_periode' => $label_periode, 'ket_pembanding' => $ket_pembanding,
            'rentang_label' => $tglId($mulai).' – '.$tglId($akhir),
            'bisa_mundur' => $tertua !== null && substr((string) $tertua, 0, 10) < $a,
            'bisa_maju' => $geser > 0,
        ];
    }

    /** Variabel periode yang dibutuhkan partial pemilih periode di view. */
    private function kepala(array $p): array
    {
        return array_intersect_key($p, array_flip([
            'periode', 'geser', 'label_periode', 'rentang_label', 'ket_pembanding', 'bisa_mundur', 'bisa_maju',
        ]));
    }

    private function pendapatanLunas(string $a, string $b): int
    {
        return (int) DB::table('transaksi')->where('status_bayar', 'Lunas')
            ->whereBetween('tanggal', [$a, $b])->sum('total_bayar');
    }

    /** Pendapatan lunas per hari pada periode (dan, bila diminta, periode pembanding untuk garis perbandingan). */
    private function grafikHarian(array $p, bool $denganPembanding): array
    {
        $perHari = fn ($x, $y) => DB::table('transaksi')->where('status_bayar', 'Lunas')
            ->whereBetween('tanggal', [$x, $y])
            ->selectRaw('tanggal, COALESCE(SUM(total_bayar),0) AS total')
            ->groupBy('tanggal')->pluck('total', 'tanggal');
        $per_hari = $perHari($p['a'], $p['b']);
        $per_hari_lalu = $denganPembanding ? $perHari($p['a0'], $p['b0']) : collect();

        $nama_hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $labels = $nilai = $labels_lalu = $nilai_lalu = [];
        $puncak = null;
        for ($i = 0; $i < $p['jumlah_hari']; $i++) {
            $d = $p['mulai']->copy()->addDays($i);
            $v = (int) ($per_hari[$d->toDateString()] ?? 0);
            $labels[] = $d->format('d/m');
            $nilai[] = $v;
            if ($v > 0 && ($puncak === null || $v > $puncak['nilai'])) {
                $puncak = ['hari' => $nama_hari[$d->dayOfWeek], 'tgl' => $d->toDateString(), 'nilai' => $v];
            }

            if ($denganPembanding) {
                $dl = $p['a0c']->copy()->addDays($i);
                if ($dl->gt($p['b0c'])) { // bulan pembanding lebih pendek: tidak ada titik
                    $labels_lalu[] = null;
                    $nilai_lalu[] = null;
                } else {
                    $labels_lalu[] = $dl->format('d/m');
                    $nilai_lalu[] = (int) ($per_hari_lalu[$dl->toDateString()] ?? 0);
                }
            }
        }

        return [
            'labels' => $labels, 'nilai' => $nilai, 'puncak' => $puncak,
            'labels_sebelumnya' => $labels_lalu, 'nilai_sebelumnya' => $nilai_lalu,
        ];
    }

    /** Hitungan stok saat ini (tidak tergantung periode). */
    private function ringkasStok(): array
    {
        $batas = self::BATAS_STOK_MENIPIS;

        return [
            'batas_stok' => $batas,
            'jumlah_produk' => DB::table('produk')->count(),
            'jumlah_habis' => DB::table('produk')->where('stok', '<=', 0)->count(),
            'jumlah_menipis' => DB::table('produk')->where('stok', '>', 0)->where('stok', '<=', $batas)->count(),
        ];
    }
}
