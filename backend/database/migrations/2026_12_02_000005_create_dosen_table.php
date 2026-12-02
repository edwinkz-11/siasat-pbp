<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('dosen', function (Blueprint $table) {
            $table->string('kode_dosen', 10)->primary();
            $table->foreignId('id_akun')->unique()->constrained('akun', 'id_akun')->restrictOnDelete();
            $table->string('nidn', 20)->nullable()->unique();
            $table->string('nama_dosen', 100);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dosen');
    }
};
