<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Kapster tidak lagi dihapus, melainkan dinonaktifkan agar riwayat transaksi tetap menyimpan namanya.
return new class extends Migration
{
    public function up(): void
    {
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
