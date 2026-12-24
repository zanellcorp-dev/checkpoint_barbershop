<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('transaksi_produk')) {
            return;
        }
        Schema::create('transaksi_produk', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('transaksi_id');
            $t->unsignedInteger('produk_id')->nullable();
            $t->string('nama_produk', 100);
            $t->integer('qty')->default(1);
            $t->integer('harga_satuan')->default(0);
            $t->integer('subtotal')->default(0);

            $t->unique(['transaksi_id', 'produk_id'], 'uniq_trx_produk');
            $t->foreign('transaksi_id')->references('id')->on('transaksi')->cascadeOnDelete();
            $t->foreign('produk_id')->references('id')->on('produk')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_produk');
    }
};
