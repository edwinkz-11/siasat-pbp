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
        Schema::table('prodi', function (Blueprint $table) {
            $table->unsignedSmallInteger('sks_min_lulus')->default(144)->after('jenjang');
            $table->decimal('biaya_registrasi', 12, 2)->default(0)->after('sks_min_lulus');
            $table->decimal('biaya_bpp', 12, 2)->default(0)->after('biaya_registrasi');
            $table->decimal('biaya_per_sks', 12, 2)->default(0)->after('biaya_bpp');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('prodi', function (Blueprint $table) {
            $table->dropColumn([
                'sks_min_lulus',
                'biaya_registrasi',
                'biaya_bpp',
                'biaya_per_sks',
            ]);
        });
    }
};
