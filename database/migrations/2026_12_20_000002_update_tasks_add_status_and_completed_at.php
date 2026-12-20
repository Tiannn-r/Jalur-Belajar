<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            if (! Schema::hasColumn('tasks', 'status')) {
                $table->string('status', 20)->default('belum')->after('title');
            }
            if (! Schema::hasColumn('tasks', 'completed_at')) {
                $table->timestamp('completed_at')->nullable()->after('position');
            }
            $table->index(['topic_id', 'status'], 'tasks_topic_id_status_index');
        });

        // Sinkronkan baris lama yang sudah ditandai is_done = true (lintas MySQL & SQLite)
        DB::table('tasks')
            ->where('is_done', true)
            ->update([
                'status' => 'selesai',
                'completed_at' => DB::raw('COALESCE(completed_at, updated_at, CURRENT_TIMESTAMP)'),
            ]);
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropIndex('tasks_topic_id_status_index');
            $cols = array_filter(['status', 'completed_at'], fn ($c) => Schema::hasColumn('tasks', $c));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
