<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('study_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('goal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('topic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            // status: running | on_break | paused | completed | discarded
            $table->string('status', 20)->default('running');
            // Status sub-tugas sebelum sesi ini dimulai (untuk rollback Keluar tanpa menyimpan)
            $table->string('previous_task_status', 20)->default('belum');
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->timestamp('last_heartbeat_at')->nullable();
            $table->timestamp('paused_at')->nullable();
            $table->unsignedInteger('paused_seconds')->default(0);
            $table->unsignedInteger('active_seconds')->default(0);
            $table->boolean('is_auto_paused')->default(false);
            $table->text('reflection')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['task_id', 'started_at']);
            $table->index(['status', 'last_heartbeat_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('study_sessions');
    }
};
