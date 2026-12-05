<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambah kolom tautan materi dan tautan meet pada tabel pertemuan
 * (dipakai halaman Materi Kelas dosen).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pertemuan', function (Blueprint $table): void {
            if (! Schema::hasColumn('pertemuan', 'link_materi')) {
                $table->string('link_materi', 500)->nullable()->after('materi');
            }

            if (! Schema::hasColumn('pertemuan', 'join_meet')) {
                $table->string('join_meet', 500)->nullable()->after('link_materi');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pertemuan', function (Blueprint $table): void {
            if (Schema::hasColumn('pertemuan', 'join_meet')) {
                $table->dropColumn('join_meet');
            }

            if (Schema::hasColumn('pertemuan', 'link_materi')) {
                $table->dropColumn('link_materi');
            }
        });
    }
};