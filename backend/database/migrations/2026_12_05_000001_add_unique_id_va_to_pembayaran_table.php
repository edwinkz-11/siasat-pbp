<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A virtual account is paid once. This also stops a second payment from any other code path.
     */
    public function up(): void
    {
        Schema::table('pembayaran', function (Blueprint $table): void {
            $table->unique('id_va', 'pembayaran_id_va_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pembayaran', function (Blueprint $table): void {
            $table->dropUnique('pembayaran_id_va_unique');
        });
    }
};
