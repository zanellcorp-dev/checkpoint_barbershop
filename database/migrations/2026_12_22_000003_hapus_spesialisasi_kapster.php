<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Spesialisasi kapster tidak dipakai lagi (semua kapster serba bisa), jadi kolomnya dihapus.
return new class extends Migration
{
    public function up(): void
    {
        // Di database kosong, tabel kapster dibuat oleh file create_* yang sudah tanpa kolom ini
        if (! Schema::hasTable('kapster') || ! Schema::hasColumn('kapster', 'spesialisasi')) {
            return;
        }

        Schema::table('kapster', fn (Blueprint $t) => $t->dropColumn('spesialisasi'));
    }

    public function down(): void
    {
        if (Schema::hasTable('kapster') && ! Schema::hasColumn('kapster', 'spesialisasi')) {
            Schema::table('kapster', fn (Blueprint $t) => $t->string('spesialisasi', 100)->nullable());
        }
    }
};
