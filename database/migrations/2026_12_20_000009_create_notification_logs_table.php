<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // daily_reminder | streak_risk | weekly_summary | review_reminder
            $table->string('type', 40);
            // push | email
            $table->string('channel', 20);
            $table->date('log_date');
            $table->timestamp('sent_at');
            $table->string('status', 20)->default('sent');
            $table->timestamps();

            // Jaminan anti-kirim ganda di level database
            $table->unique(['user_id', 'type', 'channel', 'log_date'], 'notification_logs_dedup_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};
