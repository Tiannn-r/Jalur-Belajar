<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('resources', function (Blueprint $table) {
            if (! Schema::hasColumn('resources', 'task_id')) {
                $table->foreignId('task_id')->nullable()->after('topic_id')->constrained()->cascadeOnDelete();
            }
            if (! Schema::hasColumn('resources', 'study_session_id')) {
                $table->foreignId('study_session_id')->nullable()->after('task_id')->constrained('study_sessions')->nullOnDelete();
            }
            $table->index(['task_id', 'study_session_id'], 'resources_task_session_index');
        });

        Schema::table('notes', function (Blueprint $table) {
            if (! Schema::hasColumn('notes', 'task_id')) {
                $table->foreignId('task_id')->nullable()->after('topic_id')->constrained()->cascadeOnDelete();
            }
            if (! Schema::hasColumn('notes', 'study_session_id')) {
                $table->foreignId('study_session_id')->nullable()->after('task_id')->constrained('study_sessions')->nullOnDelete();
            }
            $table->index(['task_id', 'study_session_id'], 'notes_task_session_index');
        });
    }

    public function down(): void
    {
        Schema::table('resources', function (Blueprint $table) {
            $table->dropIndex('resources_task_session_index');
            if (Schema::hasColumn('resources', 'study_session_id')) {
                $table->dropConstrainedForeignId('study_session_id');
            }
            if (Schema::hasColumn('resources', 'task_id')) {
                $table->dropConstrainedForeignId('task_id');
            }
        });

        Schema::table('notes', function (Blueprint $table) {
            $table->dropIndex('notes_task_session_index');
            if (Schema::hasColumn('notes', 'study_session_id')) {
                $table->dropConstrainedForeignId('study_session_id');
            }
            if (Schema::hasColumn('notes', 'task_id')) {
                $table->dropConstrainedForeignId('task_id');
            }
        });
    }
};
