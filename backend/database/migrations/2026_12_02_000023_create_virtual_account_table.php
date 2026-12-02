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
        Schema::create('virtual_account', function (Blueprint $table) {
            $table->id('id_va');
            $table->foreignId('id_tagihan')->constrained('tagihan', 'id_tagihan')->restrictOnDelete();
            $table->string('nomor_va', 20)->unique();
            $table->decimal('nominal', 12, 2);
            $table->dateTime('expired_at');
            $table->enum('status', ['AKTIF', 'KEDALUWARSA', 'TERBAYAR', 'BATAL'])->default('AKTIF');
            $table->dateTime('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('virtual_account');
    }
};
