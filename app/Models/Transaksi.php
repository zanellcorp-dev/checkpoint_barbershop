<?php

namespace App\Models;

use App\Support\Jam;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaksi extends Model
{
    protected $table = 'transaksi';

    /** Tabel transaksi hanya punya kolom created_at */
    public const UPDATED_AT = null;

    protected $fillable = [
        'kode_trx', 'user_id', 'tipe_kunjungan', 'nama_pelanggan', 'no_wa', 'layanan_id', 'kapster_id',
        'tanggal', 'jam_mulai', 'jam_selesai', 'catatan', 'total_bayar', 'metode_bayar',
        'status_layanan', 'status_bayar',
    ];

    public function layanan(): BelongsTo
    {
        return $this->belongsTo(Layanan::class, 'layanan_id');
    }

    public function kapster(): BelongsTo
    {
        return $this->belongsTo(Kapster::class, 'kapster_id');
    }

    public function produkTambahan(): HasMany
    {
        return $this->hasMany(TransaksiProduk::class, 'transaksi_id');
    }

    // Alias supaya tampilan bisa memakai $t['nama_layanan'], $t['nama_kapster'], $t['durasi']
    public function getNamaLayananAttribute(): ?string
    {
        return $this->layanan?->nama;
    }

    public function getNamaKapsterAttribute(): ?string
    {
        return $this->kapster?->nama;
    }

    public function getDurasiAttribute(): ?int
    {
        return $this->layanan?->durasi;
    }

    /**
     * Aturan tombol "Mulai Dilayani":
     * - Walk-in: selalu boleh dimulai.
     * - Booking: terkunci sampai TOLERANSI_MULAI_MENIT sebelum jam booking (tanggal depan terkunci penuh).
     *   Booking yang jamnya sudah lewat tetap boleh dimulai.
     * Mengembalikan [boleh(bool), keterangan_waktu_buka(string)].
     */
    public function statusMulaiLayanan(): array
    {
        if ($this->tipe_kunjungan === 'Walk-in') {
            return [true, ''];
        }
        $hariIni = date('Y-m-d');
        $bukaMenit = max(0, Jam::keMenit($this->jam_mulai) - Jam::TOLERANSI_MULAI_MENIT);
        if ($this->tanggal > $hariIni) {
            return [false, date('d M', strtotime($this->tanggal)).' '.Jam::dariMenit($bukaMenit)];
        }
        if ($this->tanggal === $hariIni && Jam::sekarangMenit() < $bukaMenit) {
            return [false, Jam::dariMenit($bukaMenit)];
        }

        return [true, ''];
    }

    /** Kode transaksi unik: #TRX + yymmdd + 3 digit acak */
    public static function buatKode(): string
    {
        do {
            $kode = '#TRX'.date('ymd').random_int(100, 999);
        } while (static::where('kode_trx', $kode)->exists());

        return $kode;
    }
}
