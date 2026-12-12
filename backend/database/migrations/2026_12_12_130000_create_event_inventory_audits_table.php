<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_inventory_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->uuid('operation_id')->unique();
            $table->unsignedInteger('previous_reserved_count');
            $table->unsignedInteger('previous_sold_count');
            $table->unsignedInteger('new_reserved_count');
            $table->unsignedInteger('new_sold_count');
            $table->unsignedInteger('active_pending_count');
            $table->unsignedInteger('active_confirmed_count');
            $table->text('reason');
            $table->string('operator');
            $table->string('backup_reference');
            $table->timestamp('recorded_at');

            $table->index(['event_id', 'recorded_at']);
        });

        DB::unprepared(
            "CREATE TRIGGER `trg_event_inventory_audits_no_update`
            BEFORE UPDATE ON `event_inventory_audits`
            FOR EACH ROW
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Inventory audit records are append-only'"
        );

        DB::unprepared(
            "CREATE TRIGGER `trg_event_inventory_audits_no_delete`
            BEFORE DELETE ON `event_inventory_audits`
            FOR EACH ROW
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Inventory audit records are append-only'"
        );
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS `trg_event_inventory_audits_no_update`');
        DB::unprepared('DROP TRIGGER IF EXISTS `trg_event_inventory_audits_no_delete`');
        Schema::dropIfExists('event_inventory_audits');
    }
};
