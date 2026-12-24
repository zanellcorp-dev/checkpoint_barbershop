<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kapster')) {
            return;
        }
        Schema::create('kapster', function (Blueprint $t) {
            $t->string('id', 10)->primary();
            $t->string('nama', 100);
            $t->string('spesialisasi', 100);
            $t->enum('status', ['Aktif', 'Libur', 'Nonaktif'])->default('Aktif');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kapster');
    }
};
