<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menghapus perilaku bawaan MariaDB/MySQL `ON UPDATE current_timestamp()` pada kolom
 * timestamp non-nullable pertama (`started_at`, `sent_at`, `awarded_at`) dengan
 * mengubah tipe kolom menjadi `DATETIME NOT NULL` secara aman tanpa menghapus data.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::statement('ALTER TABLE `study_sessions` MODIFY COLUMN `started_at` DATETIME NOT NULL');
        DB::statement('ALTER TABLE `notification_logs` MODIFY COLUMN `sent_at` DATETIME NOT NULL');
        DB::statement('ALTER TABLE `user_badges` MODIFY COLUMN `awarded_at` DATETIME NOT NULL');
    }

    public function down(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::statement('ALTER TABLE `study_sessions` MODIFY COLUMN `started_at` TIMESTAMP NOT NULL');
        DB::statement('ALTER TABLE `notification_logs` MODIFY COLUMN `sent_at` TIMESTAMP NOT NULL');
        DB::statement('ALTER TABLE `user_badges` MODIFY COLUMN `awarded_at` TIMESTAMP NOT NULL');
    }
};
