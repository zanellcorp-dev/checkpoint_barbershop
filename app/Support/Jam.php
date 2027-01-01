<?php

namespace App\Support;

/**
 * Utilitas jam operasional (format teks "HH.MM", slot 30 menit, WIB).
 */
class Jam
{
    /** Slot jam operasional per 30 menit (09.00 - 20.30 WIB) */
    public const SLOT = [
        '09.00', '09.30', '10.00', '10.30', '11.00', '11.30',
        '12.00', '12.30', '13.00', '13.30', '14.00', '14.30',
        '15.00', '15.30', '16.00', '16.30', '17.00', '17.30',
        '18.00', '18.30', '19.00', '19.30', '20.00', '20.30',
    ];

    /** Batas terakhir menerima pelanggan baru (booking maupun walk-in): 20.30. Yang sudah masuk tetap dilayani. */
    public const BATAS_TERIMA_MENIT = 1230;

    /** Tombol "Mulai Dilayani" booking terbuka sekian menit sebelum jam booking */
    public const TOLERANSI_MULAI_MENIT = 15;

    public static function keMenit($jam): int
    {
        $parts = explode('.', str_replace(':', '.', trim((string) $jam)));

        return ((int) ($parts[0] ?? 0)) * 60 + ((int) ($parts[1] ?? 0));
    }

    public static function dariMenit($menit): string
    {
        $menit = max(0, (int) $menit);

        return sprintf('%02d.%02d', intdiv($menit, 60) % 24, $menit % 60);
    }

    /** Menit sejak 00.00 pada saat ini (WIB) */
    public static function sekarangMenit(): int
    {
        return ((int) date('G') * 60) + (int) date('i');
    }

    /** Bulatkan ke slot 30 menit terdekat, dibatasi 09.00 - 20.30 */
    public static function snap30(?int $menit = null): string
    {
        if ($menit === null) {
            $menit = self::sekarangMenit();
        }
        $snapped = (int) (round($menit / 30) * 30);
        $snapped = min(max($snapped, 540), 1230);

        return self::dariMenit($snapped);
    }
}
