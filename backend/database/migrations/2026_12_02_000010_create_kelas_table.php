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
        Schema::create('kelas', function (Blueprint $table) {
            $table->id('id_kelas');
            $table->string('kode_mk', 15);
            $table->foreignId('id_periode')->constrained('periode_akademik', 'id_periode')->restrictOnDelete();
            $table->string('kode_kelas', 5);
            $table->unsignedSmallInteger('kuota');

            $table->foreign('kode_mk')->references('kode_mk')->on('matakuliah')->restrictOnDelete();
            $table->unique(['kode_mk', 'id_periode', 'kode_kelas']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kelas');
    }
};
