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
        Schema::table('nilai', function (Blueprint $table) {
            $table->string('nilai_huruf_snapshot', 2)->nullable()->after('nilai_angka');
            $table->decimal('bobot_snapshot', 3, 2)->nullable()->after('nilai_huruf_snapshot');
            $table->unsignedTinyInteger('sks_snapshot')->nullable()->after('bobot_snapshot');
            $table->string('diinput_oleh', 10)->nullable()->after('sks_snapshot');

            $table->foreign('diinput_oleh')->references('kode_dosen')->on('dosen')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('nilai', function (Blueprint $table) {
            $table->dropForeign(['diinput_oleh']);
            $table->dropColumn([
                'nilai_huruf_snapshot',
                'bobot_snapshot',
                'sks_snapshot',
                'diinput_oleh',
            ]);
        });
    }
};
