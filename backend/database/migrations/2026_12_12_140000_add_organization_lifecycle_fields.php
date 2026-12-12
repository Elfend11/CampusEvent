<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->foreignId('cio_user_id')
                ->nullable()
                ->after('status')
                ->constrained('users')
                ->restrictOnDelete();
        });

        DB::statement(
            "ALTER TABLE `organizations` ADD CONSTRAINT `chk_organizations_status` CHECK (`status` IN ('ACTIVE', 'INACTIVE', 'SUSPENDED'))"
        );

        Schema::create('organization_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('old_status', 20);
            $table->string('new_status', 20);
            $table->text('reason');
            $table->timestamp('changed_at');
            $table->index(['organization_id', 'changed_at']);
        });

        DB::statement(
            "ALTER TABLE `organization_status_history` ADD CONSTRAINT `chk_org_status_history_old_status` CHECK (`old_status` IN ('ACTIVE', 'INACTIVE', 'SUSPENDED'))"
        );
        DB::statement(
            "ALTER TABLE `organization_status_history` ADD CONSTRAINT `chk_org_status_history_new_status` CHECK (`new_status` IN ('ACTIVE', 'INACTIVE', 'SUSPENDED'))"
        );
        DB::statement(
            'ALTER TABLE `organization_status_history` ADD CONSTRAINT `chk_org_status_history_transition` CHECK (`old_status` <> `new_status`)'
        );

        DB::unprepared(
            "CREATE TRIGGER `trg_organization_status_history_no_update`
            BEFORE UPDATE ON `organization_status_history`
            FOR EACH ROW
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Organization status history is append-only'"
        );

        DB::unprepared(
            "CREATE TRIGGER `trg_organization_status_history_no_delete`
            BEFORE DELETE ON `organization_status_history`
            FOR EACH ROW
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Organization status history is append-only'"
        );
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS `trg_organization_status_history_no_update`');
        DB::unprepared('DROP TRIGGER IF EXISTS `trg_organization_status_history_no_delete`');
        Schema::dropIfExists('organization_status_history');
        DB::statement('ALTER TABLE `organizations` DROP CONSTRAINT `chk_organizations_status`');

        Schema::table('organizations', function (Blueprint $table) {
            $table->dropForeign(['cio_user_id']);
            $table->dropColumn('cio_user_id');
        });
    }
};
