<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Kapster tidak lagi dihapus, melainkan dinonaktifkan agar riwayat transaksi tetap menyimpan namanya.
return new class extends Migration
{
    public function up(): void
    {
        // Di database kosong, tabelnya dibuat oleh file create_* (yang sudah memuat perubahan ini)
        if (! Schema::hasTable('kapster')) {
            return;
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE kapster MODIFY status ENUM('Aktif','Libur','Nonaktif') NOT NULL DEFAULT 'Aktif'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("UPDATE kapster SET status = 'Libur' WHERE status = 'Nonaktif'");
            DB::statement("ALTER TABLE kapster MODIFY status ENUM('Aktif','Libur') NOT NULL DEFAULT 'Aktif'");
        }
    }
};
