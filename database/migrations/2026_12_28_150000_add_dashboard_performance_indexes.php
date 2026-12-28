<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->index(['status', 'due_date'], 'idx_bills_status_due_date');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->index(['payment_date', 'method'], 'idx_payments_date_method');
        });

        Schema::table('plot_and_units', function (Blueprint $table) {
            $table->index(['status', 'is_custom_rate'], 'idx_units_status_custom_rate');
        });
    }

    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->dropIndex('idx_bills_status_due_date');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex('idx_payments_date_method');
        });

        Schema::table('plot_and_units', function (Blueprint $table) {
            $table->dropIndex('idx_units_status_custom_rate');
        });
    }
};
