<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('produk')) {
            return;
        }
        Schema::create('produk', function (Blueprint $t) {
            $t->increments('id');
            $t->string('nama', 100);
            $t->integer('harga')->default(0);
            $t->integer('stok')->default(0);
            $t->string('gambar', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produk');
    }
};
