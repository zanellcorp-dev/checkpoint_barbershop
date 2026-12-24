<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OwnerController extends Controller
{
    // Produk dengan stok sama dengan atau di bawah angka ini dianggap menipis
    private const BATAS_STOK_MENIPIS = 5;

    public function index(Request $request)
    {
        // Periode laporan: 7 hari terakhir, 30 hari terakhir, atau bulan berjalan
        $periode = in_array($request->query('periode'), ['7', '30', 'bulan'], true) ? $request->query('periode') : '7';
        $jumlah_hari = $periode === 'bulan' ? (int) now()->day : (int) $periode;
        $label_periode = ['7' => '7 hari terakhir', '30' => '30 hari terakhir', 'bulan' => 'Bulan ini'][$periode];

        $akhir = now()->startOfDay();
        $mulai = $akhir->copy()->subDays($jumlah_hari - 1);
        $a = $mulai->toDateString();
        $b = $akhir->toDateString();
        // Periode pembanding: rentang hari yang sama panjang tepat sebelum periode ini
        $a0 = $mulai->copy()->subDays($jumlah_hari)->toDateString();
        $b0 = $mulai->copy()->subDay()->toDateString();

        $lunas = fn ($x, $y) => (int) DB::table('transaksi')->where('status_bayar', 'Lunas')
            ->whereBetween('tanggal', [$x, $y])->sum('total_bayar');
        $pendapatan = $lunas($a, $b);
        $pendapatan_sebelumnya = $lunas($a0, $b0);
        $selisih = $pendapatan_sebelumnya > 0
            ? (int) round(($pendapatan - $pendapatan_sebelumnya) / $pendapatan_sebelumnya * 100) : null;
        $rata_harian = (int) round($pendapatan / $jumlah_hari);

        $aktivitas_layanan = DB::table('transaksi')->where('status_layanan', '<>', 'Dibatalkan')
            ->whereBetween('tanggal', [$a, $b])->count();

        // Kinerja barber pada periode ini (kapster nonaktif tanpa layanan di periode ini disembunyikan)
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

        // Pendapatan per hari pada periode
        $per_hari = DB::table('transaksi')->where('status_bayar', 'Lunas')
            ->whereBetween('tanggal', [$a, $b])
            ->selectRaw('tanggal, COALESCE(SUM(total_bayar),0) AS total')
            ->groupBy('tanggal')->pluck('total', 'tanggal');

        $nama_hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $grafik_labels = [];
        $grafik_nilai = [];
        $puncak = null;
        for ($i = 0; $i < $jumlah_hari; $i++) {
            $d = $mulai->copy()->addDays($i);
            $nilai = (int) ($per_hari[$d->toDateString()] ?? 0);
            $grafik_labels[] = $d->format('d/m');
            $grafik_nilai[] = $nilai;
            if ($nilai > 0 && ($puncak === null || $nilai > $puncak['nilai'])) {
                $puncak = ['hari' => $nama_hari[$d->dayOfWeek], 'tgl' => $d->toDateString(), 'nilai' => $nilai];
            }
        }

        // Laporan produk (hanya transaksi lunas pada periode ini)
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

        // Stok menipis (kondisi saat ini, tidak tergantung periode)
        $batas_stok = self::BATAS_STOK_MENIPIS;
        $stok_menipis = DB::table('produk')->where('stok', '<=', $batas_stok)->orderBy('stok')->orderBy('nama')
            ->get(['nama', 'stok'])->map(fn ($r) => (array) $r);

        return view('owner.dashboard', compact(
            'periode', 'label_periode', 'pendapatan', 'pendapatan_sebelumnya', 'selisih', 'rata_harian',
            'aktivitas_layanan', 'kinerja_barber', 'layanan_terlaris', 'grafik_labels', 'grafik_nilai', 'puncak',
            'pendapatan_produk', 'pendapatan_layanan', 'persen_produk', 'produk_terlaris', 'stok_menipis', 'batas_stok'
        ));
    }
}
