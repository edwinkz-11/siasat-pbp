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
        Schema::create('keaktifan_mahasiswa', function (Blueprint $table) {
            $table->id('id_keaktifan');
            $table->string('nim', 15);
            $table->foreignId('id_kategori')->constrained('kategori_keaktifan', 'id_kategori')->restrictOnDelete();
            $table->string('nama_kegiatan', 150);
            $table->date('tanggal_kegiatan');
            $table->integer('poin');
            $table->string('keterangan', 255)->nullable();
            $table->dateTime('created_at')->useCurrent();

            $table->foreign('nim')->references('nim')->on('mahasiswa')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('keaktifan_mahasiswa');
    }
};
