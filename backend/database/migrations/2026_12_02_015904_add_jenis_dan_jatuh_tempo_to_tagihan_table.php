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
        Schema::table('tagihan', function (Blueprint $table) {
            $table->enum('jenis', ['REGISTRASI', 'PELUNASAN'])->default('REGISTRASI')->after('id_periode');
            $table->date('jatuh_tempo')->nullable()->after('no_tagihan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tagihan', function (Blueprint $table) {
            $table->dropColumn(['jenis', 'jatuh_tempo']);
        });
    }
};
