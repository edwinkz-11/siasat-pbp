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
        Schema::create('periode_akademik', function (Blueprint $table) {
            $table->id('id_periode');
            $table->string('tahun_ajaran', 9);
            $table->enum('tipe_semester', ['GANJIL', 'GENAP', 'PENDEK']);
            $table->date('tgl_mulai');
            $table->date('tgl_selesai');
            $table->dateTime('reg_ulang_buka');
            $table->dateTime('reg_ulang_tutup');
            $table->dateTime('krs_buka');
            $table->dateTime('krs_tutup');
            $table->boolean('is_aktif')->default(false);

            $table->unique(['tahun_ajaran', 'tipe_semester']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('periode_akademik');
    }
};
