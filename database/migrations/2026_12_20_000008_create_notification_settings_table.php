<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('push_enabled')->default(false);
            $table->boolean('email_enabled')->default(true);
            $table->string('daily_reminder_time', 5)->default('19:00');
            $table->string('streak_risk_time', 5)->default('21:00');
            $table->boolean('weekly_summary_email')->default(false);
            $table->boolean('review_reminder_enabled')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_settings');
    }
};
