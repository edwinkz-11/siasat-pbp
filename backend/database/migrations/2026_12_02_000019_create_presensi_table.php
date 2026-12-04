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
            $table->unsignedBigInteger('id_kelas');
            $table->unsignedBigInteger('id_krs');
            $table->unsignedSmallInteger('pertemuan_ke');
            $table->date('tanggal');
            $table->string('status', 10); // HADIR, IZIN, SAKIT, ALPA
            $table->timestamps();

            $table->unique(['id_krs', 'pertemuan_ke']);
            $table->index(['id_kelas', 'pertemuan_ke']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presensi');
    }
};