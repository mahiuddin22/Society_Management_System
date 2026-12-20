<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collector_road', function (Blueprint $table) {
            $table->id();
            $table->foreignId('road_id')->constrained('roads')->cascadeOnDelete();
            $table->foreignId('collector_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['road_id', 'collector_id']);
        });

        DB::table('roads')
            ->whereNotNull('collector_id')
            ->orderBy('id')
            ->chunk(500, function ($roads) {
                $now = now();
                $assignments = $roads->map(fn ($road) => [
                    'road_id' => $road->id,
                    'collector_id' => $road->collector_id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all();

                if ($assignments) {
                    DB::table('collector_road')->insertOrIgnore($assignments);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('collector_road');
    }
};
