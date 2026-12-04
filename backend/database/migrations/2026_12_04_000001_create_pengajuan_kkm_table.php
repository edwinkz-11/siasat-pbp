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
        Schema::table('keaktifan_mahasiswa', function (Blueprint $table): void {
            $table->string('posisi', 150)->nullable()->after('nama_kegiatan');
            $table->string('tingkat', 50)->nullable()->after('posisi');
        });

        Schema::create('pengajuan_kkm', function (Blueprint $table): void {
            $table->id('id_pengajuan');
            $table->string('nim', 15);
            $table->string('jenis_kegiatan', 150);
            $table->string('kegiatan', 150);
            $table->string('posisi', 150);
            $table->string('nama_kegiatan', 500);
            $table->string('waktu_kegiatan', 100);
            $table->string('kategori', 50);
            $table->string('file_bukti', 255);
            $table->string('nama_file_bukti', 255);
            $table->string('status', 20)->default('DIAJUKAN');
            $table->dateTime('created_at')->useCurrent();

            $table->foreign('nim')->references('nim')->on('mahasiswa')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengajuan_kkm');

        Schema::table('keaktifan_mahasiswa', function (Blueprint $table): void {
            $table->dropColumn(['posisi', 'tingkat']);
        });
    }
};

