<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Database lama sudah punya tabel ini: lewati agar data tidak tersentuh.
        if (Schema::hasTable('users')) {
            return;
        }
        Schema::create('users', function (Blueprint $t) {
            $t->increments('id');
            $t->string('nama', 100);
            $t->string('email', 100)->unique();
            $t->string('no_hp', 20)->nullable();
            $t->string('password', 255);
            $t->enum('role', ['customer', 'kasir', 'admin', 'owner'])->default('customer');
            $t->enum('status', ['Aktif', 'Libur', 'Nonaktif'])->default('Aktif');
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
