<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_admin', function (Blueprint $table) {
            $table->id('id_riwayat');
            // Username disalin, bukan FK, supaya riwayat tetap utuh bila akunnya dihapus.
            $table->string('username', 50);
            $table->string('aksi', 60);
            $table->string('sasaran', 100)->nullable();
            $table->text('keterangan')->nullable();
            $table->dateTime('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_admin');
    }
};
