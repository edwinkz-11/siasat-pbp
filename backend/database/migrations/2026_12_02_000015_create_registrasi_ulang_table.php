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
        Schema::create('registrasi_ulang', function (Blueprint $table) {
            $table->id('id_registrasi');
            $table->string('nim', 15);
            $table->foreignId('id_periode')->constrained('periode_akademik', 'id_periode')->restrictOnDelete();
            $table->unsignedTinyInteger('semester_ke');
            $table->unsignedTinyInteger('beban_sks_maks');
            $table->enum('status', ['BELUM', 'SELESAI'])->default('BELUM');
            $table->dateTime('tgl_registrasi')->nullable();

            $table->foreign('nim')->references('nim')->on('mahasiswa')->restrictOnDelete();
            $table->unique(['nim', 'id_periode']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('registrasi_ulang');
    }
};
