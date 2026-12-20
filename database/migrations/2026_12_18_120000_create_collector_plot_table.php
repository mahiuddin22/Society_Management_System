<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collector_plot', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plot_and_unit_id')->constrained('plot_and_units')->cascadeOnDelete();
            $table->foreignId('collector_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['plot_and_unit_id', 'collector_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collector_plot');
    }
};
