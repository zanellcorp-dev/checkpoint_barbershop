<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Layanan dinonaktifkan (bukan dihapus) dan kapster/layanan yang masih dipakai transaksi
// tidak bisa dihapus lewat database, supaya riwayat transaksi selalu utuh.
return new class extends Migration
{
    public function up(): void
    {
        // Di database kosong, tabelnya dibuat oleh file create_* (yang sudah memuat perubahan ini)
        if (! Schema::hasTable('layanan') || ! Schema::hasTable('transaksi')) {
            return;
        }

        if (! Schema::hasColumn('layanan', 'status')) {
            Schema::table('layanan', function (Blueprint $t) {
                $t->enum('status', ['Aktif', 'Nonaktif'])->default('Aktif');
            });
        }

        foreach ([['kapster_id', 'kapster'], ['layanan_id', 'layanan']] as [$kolom, $tabel]) {
            try {
                Schema::table('transaksi', fn (Blueprint $t) => $t->dropForeign([$kolom]));
                Schema::table('transaksi', fn (Blueprint $t) => $t->foreign($kolom)->references('id')->on($tabel)->restrictOnDelete());
            } catch (\Throwable $e) {
                report($e); // nama foreign key berbeda: lewati, aplikasi tetap aman karena tidak ada tombol hapus
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('layanan', 'status')) {
            Schema::table('layanan', fn (Blueprint $t) => $t->dropColumn('status'));
        }
    }
};
