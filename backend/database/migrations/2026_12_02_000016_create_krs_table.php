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
        Schema::create('krs', function (Blueprint $table) {
            $table->id('id_krs');
            $table->string('nim', 15);
            $table->foreignId('id_kelas')->constrained('kelas', 'id_kelas')->restrictOnDelete();
            $table->enum('jenis_ambil', ['B', 'U'])->default('B');
            $table->enum('status', ['DIAJUKAN', 'DISETUJUI', 'DITOLAK', 'BATAL'])->default('DIAJUKAN');
            $table->string('disetujui_oleh', 10)->nullable();
            $table->dateTime('tgl_persetujuan')->nullable();
            $table->string('keterangan', 100)->nullable();
            $table->dateTime('tgl_ambil')->useCurrent();

            $table->foreign('nim')->references('nim')->on('mahasiswa')->restrictOnDelete();
            $table->foreign('disetujui_oleh')->references('kode_dosen')->on('dosen')->restrictOnDelete();
            $table->unique(['nim', 'id_kelas']);
            $table->index(['id_kelas', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('krs');
    }
};
