<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hasil verifikasi Admin atas pengajuan poin KKM. Semua kolom kosong selama status DIAJUKAN.
     */
    public function up(): void
    {
        Schema::table('pengajuan_kkm', function (Blueprint $table): void {
            $table->unsignedBigInteger('id_keaktifan')->nullable()->index();
            $table->string('alasan_penolakan', 255)->nullable();
            $table->unsignedBigInteger('id_akun_verifikator')->nullable();
            $table->dateTime('diverifikasi_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pengajuan_kkm', function (Blueprint $table): void {
            $table->dropIndex(['id_keaktifan']);
            $table->dropColumn(['id_keaktifan', 'alasan_penolakan', 'id_akun_verifikator', 'diverifikasi_at']);
        });
    }
};
