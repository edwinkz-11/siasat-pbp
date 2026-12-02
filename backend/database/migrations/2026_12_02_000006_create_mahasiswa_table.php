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
        Schema::create('mahasiswa', function (Blueprint $table) {
            $table->string('nim', 15)->primary();
            $table->foreignId('id_prodi')->constrained('prodi', 'id_prodi')->restrictOnDelete();
            $table->foreignId('id_akun')->unique()->constrained('akun', 'id_akun')->restrictOnDelete();
            $table->string('kode_dosen_pa', 10)->nullable();
            $table->string('nama', 100);
            $table->unsignedSmallInteger('angkatan');
            $table->enum('status_akademik', ['AKTIF', 'CUTI', 'NONAKTIF', 'LULUS', 'DO'])->default('AKTIF');
            $table->dateTime('created_at')->useCurrent();

            $table->foreign('kode_dosen_pa')->references('kode_dosen')->on('dosen')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mahasiswa');
    }
};
