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
        Schema::table('admissions', function (Blueprint $table) {
            $table->string('attending_physician')->nullable();
        });
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->timestamp('routed_at')->nullable();
        });
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->decimal('disposal_unit_cost', 12, 2)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropColumn('disposal_unit_cost');
        });
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropColumn('routed_at');
        });
        Schema::table('admissions', function (Blueprint $table) {
            $table->dropColumn('attending_physician');
        });
    }
};
