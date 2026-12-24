<?php

namespace App\Services;

use App\Models\Transaksi;
use App\Support\Jam;

class JadwalService
{
    /**
     * Apakah rentang [$mulai, $selesai) (menit) bentrok dengan transaksi aktif kapster pada tanggal tsb.
     * Transaksi berstatus Selesai / Dibatalkan diabaikan.
     */
    public static function bentrok(string $kapsterId, string $tanggal, int $mulai, int $selesai, ?int $kecualiId = null): bool
    {
        $q = Transaksi::where('kapster_id', $kapsterId)
            ->where('tanggal', $tanggal)
            ->whereNotIn('status_layanan', ['Selesai', 'Dibatalkan']);
        if ($kecualiId !== null) {
            $q->where('id', '!=', $kecualiId);
        }
        foreach ($q->get(['jam_mulai', 'jam_selesai']) as $row) {
            $lamaMulai = Jam::keMenit($row->jam_mulai);
            $lamaSelesai = ! empty($row->jam_selesai) ? Jam::keMenit($row->jam_selesai) : ($lamaMulai + 30);
            if ($mulai < $lamaSelesai && $selesai > $lamaMulai) {
                return true;
            }
        }

        return false;
    }
}
