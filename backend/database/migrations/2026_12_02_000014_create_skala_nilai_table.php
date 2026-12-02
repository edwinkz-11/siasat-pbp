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
        Schema::create('skala_nilai', function (Blueprint $table) {
            $table->string('nilai_huruf', 2)->primary();
            $table->decimal('bobot', 3, 2);
            $table->decimal('nilai_min', 5, 2);
            $table->decimal('nilai_max', 5, 2);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('skala_nilai');
    }
};
