<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Akun (kasir) bisa berstatus Aktif, Libur (sementara), atau Nonaktif (sudah keluar), sama seperti kapster.
return new class extends Migration
{
    public function up(): void
    {
        // Di database kosong, tabelnya dibuat oleh file create_* (yang sudah memuat perubahan ini)
        if (! Schema::hasTable('users')) {
            return;
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY status ENUM('Aktif','Libur','Nonaktif') NOT NULL DEFAULT 'Aktif'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("UPDATE users SET status = 'Nonaktif' WHERE status = 'Libur'");
            DB::statement("ALTER TABLE users MODIFY status ENUM('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif'");
        }
    }
};
