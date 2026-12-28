<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE bulksms MODIFY status ENUM('canceled', 'sent', 'pending') NULL");
        } else {
            // SQLite (in-memory tests) lacks doctrine/dbal and cannot alter enum CHECK constraints in-place.
            Schema::dropIfExists('bulksms');
            Schema::create('bulksms', function (Blueprint $table) {
                $table->id();
                $table->string('phone_no')->nullable();
                $table->enum('sms_type', ['custom', 'draft'])->nullable();
                $table->integer('draft_id')->nullable();
                $table->enum('language', ['english', 'bangla'])->nullable();
                $table->string('custom_sms')->nullable();
                $table->enum('sending_method', ['send_now', 'scheduled_message'])->nullable();
                $table->datetime('schedule_time')->nullable();
                $table->enum('status', ['canceled', 'sent', 'pending'])->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("UPDATE bulksms SET status = 'canceled' WHERE status = 'pending'");
            DB::statement("ALTER TABLE bulksms MODIFY status ENUM('canceled', 'sent') NULL");
        }
    }
};
