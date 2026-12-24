<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('transaksi')) {
            return;
        }
        Schema::create('transaksi', function (Blueprint $t) {
            $t->increments('id');
            $t->string('kode_trx', 20)->unique();
            $t->unsignedInteger('user_id')->nullable();
            $t->enum('tipe_kunjungan', ['Booking', 'Walk-in'])->default('Booking');
            $t->string('nama_pelanggan', 100);
            $t->string('no_wa', 20)->nullable();
            $t->string('layanan_id', 10)->nullable();
            $t->string('kapster_id', 10)->nullable();
            $t->date('tanggal');
            $t->string('jam_mulai', 10);   // teks 'HH.MM'
            $t->string('jam_selesai', 10); // teks 'HH.MM'
            $t->text('catatan')->nullable();
            $t->integer('total_bayar');
            $t->enum('metode_bayar', ['Tunai'])->default('Tunai');
            $t->enum('status_layanan', ['Menunggu', 'Sedang Dilayani', 'Selesai', 'Dibatalkan'])->default('Menunggu');
            $t->enum('status_bayar', ['Menunggu', 'Lunas'])->default('Menunggu');
            $t->timestamp('created_at')->useCurrent();

            $t->index(['kapster_id', 'tanggal', 'jam_mulai'], 'idx_slot');
            $t->index(['tanggal', 'status_layanan'], 'idx_tanggal_status');
            $t->foreign('layanan_id')->references('id')->on('layanan')->restrictOnDelete();
            $t->foreign('kapster_id')->references('id')->on('kapster')->restrictOnDelete();
            $t->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi');
    }
};
