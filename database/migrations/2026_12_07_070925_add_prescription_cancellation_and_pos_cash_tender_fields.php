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
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->text('cancellation_reason')->nullable();
        });
        Schema::table('pos_transactions', function (Blueprint $table) {
            $table->decimal('cash_tendered', 12, 2)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pos_transactions', function (Blueprint $table) {
            $table->dropColumn('cash_tendered');
        });
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropColumn('cancellation_reason');
        });
    }
};
