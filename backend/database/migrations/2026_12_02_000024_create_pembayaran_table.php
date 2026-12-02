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
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id('id_pembayaran');
            $table->foreignId('id_va')->constrained('virtual_account', 'id_va')->restrictOnDelete();
            $table->dateTime('waktu_bayar');
            $table->decimal('nominal_bayar', 12, 2);
            $table->string('channel', 50);
            $table->string('ref_bank', 50)->unique();
            $table->dateTime('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
