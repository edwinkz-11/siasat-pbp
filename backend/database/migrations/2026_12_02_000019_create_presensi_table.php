<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('presensi', function (Blueprint $table): void {
            $table->id('id_presensi');
            $table->unsignedBigInteger('id_pertemuan');
            $table->unsignedBigInteger('id_krs');
            $table->string('status', 10); // HADIR, IZIN, SAKIT, ALPA
            $table->dateTime('waktu_presensi')->nullable();
            $table->timestamps();

            $table->unique(['id_pertemuan', 'id_krs']);
            $table->index('id_pertemuan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presensi');
    }
};