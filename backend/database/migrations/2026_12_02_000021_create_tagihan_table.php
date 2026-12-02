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
        Schema::create('tagihan', function (Blueprint $table) {
            $table->id('id_tagihan');
            $table->string('nim', 15);
            $table->foreignId('id_periode')->constrained('periode_akademik', 'id_periode')->restrictOnDelete();
            $table->string('no_tagihan', 30)->unique();
            $table->decimal('total_tagihan', 12, 2)->default(0);
            $table->enum('status', ['BELUM_LUNAS', 'LUNAS', 'BATAL'])->default('BELUM_LUNAS');
            $table->dateTime('tgl_lunas')->nullable();
            $table->dateTime('created_at')->useCurrent();

            $table->foreign('nim')->references('nim')->on('mahasiswa')->restrictOnDelete();
            $table->index(['nim', 'id_periode', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tagihan');
    }
};
