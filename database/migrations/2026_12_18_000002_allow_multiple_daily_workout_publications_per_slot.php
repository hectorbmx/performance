<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('daily_workout_publications', 'id')) {
            return;
        }

        if (DB::getDriverName() === 'sqlite') {
            DB::statement('CREATE TABLE daily_workout_publications_new (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                slot VARCHAR(12) NOT NULL,
                daily_workout_version_id INTEGER NOT NULL,
                published_by INTEGER NULL,
                published_at DATETIME NOT NULL,
                withdrawn_by INTEGER NULL,
                withdrawn_at DATETIME NULL,
                UNIQUE(slot, daily_workout_version_id)
            )');
            DB::statement('INSERT INTO daily_workout_publications_new
                (slot, daily_workout_version_id, published_by, published_at, withdrawn_by, withdrawn_at)
                SELECT slot, daily_workout_version_id, published_by, published_at, withdrawn_by, withdrawn_at
                FROM daily_workout_publications');
            DB::statement('DROP TABLE daily_workout_publications');
            DB::statement('ALTER TABLE daily_workout_publications_new RENAME TO daily_workout_publications');
            return;
        }

        DB::statement('ALTER TABLE daily_workout_publications DROP PRIMARY KEY');
        DB::statement('ALTER TABLE daily_workout_publications ADD COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST');
        DB::statement('ALTER TABLE daily_workout_publications ADD UNIQUE KEY daily_workout_publication_slot_version_unique (slot, daily_workout_version_id)');
    }

    public function down(): void
    {
        // Non-destructive migration: preserve the latest publication per slot.
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('CREATE TABLE daily_workout_publications_old (
                slot VARCHAR(12) PRIMARY KEY,
                daily_workout_version_id INTEGER NOT NULL,
                published_by INTEGER NULL,
                published_at DATETIME NOT NULL,
                withdrawn_by INTEGER NULL,
                withdrawn_at DATETIME NULL
            )');
            DB::statement('INSERT OR REPLACE INTO daily_workout_publications_old
                (slot, daily_workout_version_id, published_by, published_at, withdrawn_by, withdrawn_at)
                SELECT slot, daily_workout_version_id, published_by, published_at, withdrawn_by, withdrawn_at
                FROM daily_workout_publications
                WHERE id IN (SELECT MAX(id) FROM daily_workout_publications GROUP BY slot)');
            DB::statement('DROP TABLE daily_workout_publications');
            DB::statement('ALTER TABLE daily_workout_publications_old RENAME TO daily_workout_publications');
            return;
        }

        DB::statement('DELETE p1 FROM daily_workout_publications p1
            INNER JOIN daily_workout_publications p2
            ON p1.slot = p2.slot AND p1.id < p2.id');
        DB::statement('ALTER TABLE daily_workout_publications DROP INDEX daily_workout_publication_slot_version_unique');
        DB::statement('ALTER TABLE daily_workout_publications DROP COLUMN id');
        DB::statement('ALTER TABLE daily_workout_publications ADD PRIMARY KEY (slot)');
    }
};
