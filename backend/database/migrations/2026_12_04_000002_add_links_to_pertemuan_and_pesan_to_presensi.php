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
        Schema::table('pertemuan', function (Blueprint $table): void {
            $table->string('link_materi', 255)->nullable()->after('materi');
            $table->string('join_meet', 255)->nullable()->after('link_materi');
        });

        Schema::table('presensi', function (Blueprint $table): void {
            $table->enum('status', ['HADIR', 'IZIN', 'SAKIT', 'ALPA'])->nullable()->change();
            $table->text('pesan')->nullable()->after('waktu_presensi');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('presensi', function (Blueprint $table): void {
            $table->dropColumn('pesan');
            $table->enum('status', ['HADIR', 'IZIN', 'SAKIT', 'ALPA'])->nullable(false)->change();
        });

        Schema::table('pertemuan', function (Blueprint $table): void {
            $table->dropColumn(['link_materi', 'join_meet']);
        });
    }
};

