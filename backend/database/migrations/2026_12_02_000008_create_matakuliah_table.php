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
        Schema::create('matakuliah', function (Blueprint $table) {
            $table->string('kode_mk', 15)->primary();
            $table->foreignId('id_prodi')->constrained('prodi', 'id_prodi')->restrictOnDelete();
            $table->string('nama_mk', 150);
            $table->unsignedTinyInteger('sks');
            $table->unsignedTinyInteger('sks_teori')->default(0);
            $table->unsignedTinyInteger('sks_praktik')->default(0);
            $table->unsignedTinyInteger('semester_paket')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('matakuliah');
    }
};
