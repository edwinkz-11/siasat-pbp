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
        Schema::create('data_administrasi', function (Blueprint $table) {
            $table->string('nim', 15)->primary();
            $table->string('tempat_lahir', 50)->nullable();
            $table->date('tanggal_lahir')->nullable();
            // Encrypted payloads exceed 16/30 chars; nik_hash preserves uniqueness per SRS 5.4.
            $table->text('no_kk')->nullable();
            $table->text('nik')->nullable();
            $table->string('nik_hash', 64)->nullable()->unique();
            $table->string('no_hp', 20)->nullable();
            $table->string('email_kontak', 100)->nullable();
            $table->text('no_rekening')->nullable();
            $table->string('nama_bank', 50)->nullable();
            $table->string('atas_nama_rekening', 100)->nullable();
            $table->string('hubungan_pemilik_rekening', 50)->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->foreign('nim')->references('nim')->on('mahasiswa')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('data_administrasi');
    }
};
