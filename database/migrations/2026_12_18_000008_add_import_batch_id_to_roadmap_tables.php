<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan import_batch_id agar data hasil import dapat diurungkan dengan tepat.
     */
    public function up(): void
    {
        Schema::table('stages', function (Blueprint $table) {
            $table->foreignId('import_batch_id')->nullable()->after('position')->constrained('import_batches')->nullOnDelete();
            $table->index('import_batch_id');
        });

        Schema::table('topics', function (Blueprint $table) {
            $table->foreignId('import_batch_id')->nullable()->after('completed_at')->constrained('import_batches')->nullOnDelete();
            $table->index('import_batch_id');
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('import_batch_id')->nullable()->after('position')->constrained('import_batches')->nullOnDelete();
            $table->index('import_batch_id');
        });
    }

    /**
     * Batalkan penambahan kolom import_batch_id.
     */
    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('import_batch_id');
        });

        Schema::table('topics', function (Blueprint $table) {
            $table->dropConstrainedForeignId('import_batch_id');
        });

        Schema::table('stages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('import_batch_id');
        });
    }
};
