<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('collector_plot', function (Blueprint $table) {
            $table->unique('plot_and_unit_id', 'collector_plot_one_collector');
        });
    }

    public function down(): void
    {
        Schema::table('collector_plot', function (Blueprint $table) {
            $table->dropUnique('collector_plot_one_collector');
        });
    }
};
