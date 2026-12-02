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
        Schema::create('presensi', function (Blueprint $table) {
            $table->id('id_presensi');
            $table->foreignId('id_pertemuan')->constrained('pertemuan', 'id_pertemuan')->cascadeOnDelete();
            $table->foreignId('id_krs')->constrained('krs', 'id_krs')->cascadeOnDelete();
            $table->enum('status', ['HADIR', 'IZIN', 'SAKIT', 'ALPA']);
            $table->dateTime('waktu_presensi')->nullable();

            $table->unique(['id_pertemuan', 'id_krs']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('presensi');
    }
};
