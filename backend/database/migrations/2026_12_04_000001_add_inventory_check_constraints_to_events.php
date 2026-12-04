<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Enforce the event inventory invariant in MySQL itself.
     *
     * The invariant only references columns of the same row, so a CHECK
     * constraint is sufficient and is enforced by MySQL 8.0.16+ (and MariaDB
     * 10.2+). Transactions and row locks remain responsible for serializing
     * concurrent mutations; the CHECK constraint is the final safety net.
     */
    public function up(): void
    {
        if (! Schema::hasTable('events')) {
            return;
        }

        DB::statement(
            'ALTER TABLE `events` ADD CONSTRAINT `chk_events_capacity_positive` CHECK (`capacity` >= 1)'
        );
        DB::statement(
            'ALTER TABLE `events` ADD CONSTRAINT `chk_events_counts_non_negative` CHECK (`reserved_count` >= 0 AND `sold_count` >= 0)'
        );
        DB::statement(
            'ALTER TABLE `events` ADD CONSTRAINT `chk_events_inventory_within_capacity` CHECK (`reserved_count` + `sold_count` <= `capacity`)'
        );
    }

    public function down(): void
    {
        if (! Schema::hasTable('events')) {
            return;
        }

        DB::statement('ALTER TABLE `events` DROP CONSTRAINT `chk_events_inventory_within_capacity`');
        DB::statement('ALTER TABLE `events` DROP CONSTRAINT `chk_events_counts_non_negative`');
        DB::statement('ALTER TABLE `events` DROP CONSTRAINT `chk_events_capacity_positive`');
    }
};
