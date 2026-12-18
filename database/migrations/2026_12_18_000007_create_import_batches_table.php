<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi untuk tabel riwayat batch import roadmap.
     */
    public function up(): void
    {
        Schema::create('import_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('goal_id')->nullable()->constrained()->nullOnDelete();
            // Sumber import: file atau text
            $table->string('source_type', 20);
            // Format import: csv, json, atau markdown
            $table->string('format', 20);
            // Menandai apakah batch ini membuat goal baru (penting saat urungkan import)
            $table->boolean('created_new_goal')->default(false);
            $table->unsignedInteger('stages_count')->default(0);
            $table->unsignedInteger('topics_count')->default(0);
            $table->unsignedInteger('tasks_count')->default(0);
            $table->unsignedInteger('warnings_count')->default(0);
            // Status: completed, undone, failed
            $table->string('status', 20)->default('completed');
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['goal_id', 'status']);
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('import_batches');
    }
};
