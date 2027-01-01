<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('layanan')) {
            return;
        }
        Schema::create('layanan', function (Blueprint $t) {
            $t->string('id', 10)->primary();
            $t->string('nama', 100);
            $t->enum('kategori', ['Potong rambut', 'Paket grooming']);
            $t->string('badge', 50)->default('PILIHAN KLASIK');
            $t->integer('durasi');
            $t->text('deskripsi')->nullable();
            $t->integer('harga');
            $t->string('gambar', 255)->nullable();
            $t->enum('status', ['Aktif', 'Nonaktif'])->default('Aktif');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('layanan');
    }
};
