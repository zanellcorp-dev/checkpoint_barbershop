<?php

namespace App\Services;

use App\Models\Kapster;
use App\Models\Transaksi;
use App\Support\Jam;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Antrean hari ini yang kapsternya mendadak tidak Aktif (Libur/Nonaktif) harus dipindahkan
 * ke kapster lain atau dibatalkan. Status "terdampak" selalu dihitung dari data yang ada.
 */
class PenggantiKapster
{
    public static function terdampak(Transaksi $t): bool
    {
        return $t->status_layanan === 'Menunggu'
            && substr((string) $t->tanggal, 0, 10) === date('Y-m-d')
            && $t->kapster !== null
            && $t->kapster->status !== 'Aktif';
    }

    /** Kapster Aktif lain yang kosong pada tanggal dan rentang jam transaksi ini. */
    public static function kandidat(Transaksi $t): Collection
    {
        [$mulai, $selesai] = self::rentang($t);

        return Kapster::aktif()->where('id', '!=', $t->kapster_id)->orderBy('nama')->get()
            ->reject(fn (Kapster $k) => JadwalService::bentrok((string) $k->id, substr((string) $t->tanggal, 0, 10), $mulai, $selesai, (int) $t->id))
            ->values();
    }

    /**
     * Pindahkan antrean ke kapster lain (dengan kunci yang sama seperti proses booking).
     * $userId diisi bila yang memindahkan adalah pelanggan pemilik booking.
     * Mengembalikan pesan galat, atau null bila berhasil.
     */
    public static function ganti($trxId, string $kapsterBaruId, ?int $userId = null): ?string
    {
        return DB::transaction(function () use ($trxId, $kapsterBaruId, $userId) {
            $trx = Transaksi::where('id', $trxId)
                ->when($userId !== null, fn ($q) => $q->where('user_id', $userId))
                ->lockForUpdate()->first();
            if (! $trx) {
                return 'Booking tidak ditemukan.';
            }
            Kapster::where('id', $kapsterBaruId)->lockForUpdate()->first();

            $trx->load(['kapster', 'layanan']);
            if (! self::terdampak($trx)) {
                return 'Booking ini tidak perlu dipindahkan lagi.';
            }

            $baru = Kapster::aktif()->find($kapsterBaruId);
            if (! $baru || (string) $baru->id === (string) $trx->kapster_id) {
                return 'Kapster pengganti tidak tersedia. Pilih kapster lain.';
            }

            [$mulai, $selesai] = self::rentang($trx);
            if (JadwalService::bentrok((string) $baru->id, substr((string) $trx->tanggal, 0, 10), $mulai, $selesai, (int) $trx->id)) {
                return 'Kapster '.$baru->nama.' sudah terisi pada jam '.$trx->jam_mulai.' WIB. Pilih kapster lain.';
            }

            Transaksi::where('id', $trx->id)->update(['kapster_id' => $baru->id]);

            return null;
        });
    }

    /** Pelanggan membatalkan booking miliknya yang terdampak. Mengembalikan pesan galat atau null. */
    public static function batalkanOlehPelanggan($trxId, int $userId): ?string
    {
        return DB::transaction(function () use ($trxId, $userId) {
            $trx = Transaksi::where('id', $trxId)->where('user_id', $userId)->lockForUpdate()->first();
            if (! $trx) {
                return 'Booking tidak ditemukan.';
            }
            $trx->load('kapster');
            if (! self::terdampak($trx)) {
                return 'Booking ini hanya bisa dibatalkan sendiri bila kapster pilihanmu berhalangan.';
            }

            Transaksi::where('id', $trx->id)->update(['status_layanan' => 'Dibatalkan']);

            return null;
        });
    }

    /** @return array{0:int,1:int} menit mulai dan selesai */
    private static function rentang(Transaksi $t): array
    {
        $mulai = Jam::keMenit($t->jam_mulai);
        $selesai = ! empty($t->jam_selesai) ? Jam::keMenit($t->jam_selesai) : $mulai + (int) ($t->durasi ?: 30);

        return [$mulai, $selesai];
    }
}
