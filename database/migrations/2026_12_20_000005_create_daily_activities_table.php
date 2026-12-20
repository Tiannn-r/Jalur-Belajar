<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('goal_id')->constrained()->cascadeOnDelete();
            // Tanggal lokal sesuai zona waktu pengguna
            $table->date('activity_date');
            $table->unsignedInteger('minutes')->default(0);
            $table->unsignedInteger('tasks_completed')->default(0);
            $table->unsignedInteger('sessions_count')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'goal_id', 'activity_date']);
            $table->index(['user_id', 'activity_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_activities');
    }
};
