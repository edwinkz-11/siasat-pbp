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
        Schema::create('nilai', function (Blueprint $table) {
            $table->id('id_nilai');
            $table->foreignId('id_krs')->unique()->constrained('krs', 'id_krs')->restrictOnDelete();
            $table->string('nilai_huruf', 2);
            $table->decimal('nilai_angka', 5, 2);
            $table->dateTime('updated_at')->nullable();

            $table->foreign('nilai_huruf')->references('nilai_huruf')->on('skala_nilai')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('nilai');
    }
};
