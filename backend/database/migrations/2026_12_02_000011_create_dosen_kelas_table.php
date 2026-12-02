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
        Schema::create('dosen_kelas', function (Blueprint $table) {
            $table->foreignId('id_kelas')->constrained('kelas', 'id_kelas')->cascadeOnDelete();
            $table->string('kode_dosen', 10);
            $table->enum('peran', ['KOORDINATOR', 'ANGGOTA']);

            $table->foreign('kode_dosen')->references('kode_dosen')->on('dosen')->restrictOnDelete();
            $table->primary(['id_kelas', 'kode_dosen']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dosen_kelas');
    }
};
