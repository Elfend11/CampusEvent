<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cio_transfer_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignId('old_cio_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('candidate_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('requested_by_user_id')->constrained('users')->restrictOnDelete();
            $table->string('mode', 20);
            $table->string('status', 30);
            $table->string('candidate_status', 20)->default('PENDING');
            $table->text('reason')->nullable();
            $table->text('recovery_reason')->nullable();
            $table->text('verification_notes')->nullable();
            $table->text('candidate_response_reason')->nullable();
            $table->timestamp('candidate_responded_at')->nullable();
            $table->foreignId('decided_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('decision_reason')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->unsignedBigInteger('active_organization_id')->nullable()->unique();
            $table->foreign('active_organization_id', 'cio_transfer_active_org_fk')
                ->references('id')
                ->on('organizations')
                ->restrictOnDelete();
            $table->timestamps();

            $table->index(['organization_id', 'created_at'], 'cio_transfer_org_history_idx');
            $table->index(['candidate_user_id', 'status'], 'cio_transfer_candidate_status_idx');
        });

        DB::statement(
            "ALTER TABLE `cio_transfer_requests` ADD CONSTRAINT `chk_cio_transfer_mode` CHECK (`mode` IN ('STANDARD', 'RECOVERY'))"
        );
        DB::statement(
            "ALTER TABLE `cio_transfer_requests` ADD CONSTRAINT `chk_cio_transfer_status` CHECK (`status` IN ('PENDING_CANDIDATE', 'PENDING_ADMIN', 'DECLINED', 'APPROVED', 'REJECTED'))"
        );
        DB::statement(
            "ALTER TABLE `cio_transfer_requests` ADD CONSTRAINT `chk_cio_transfer_candidate_status` CHECK (`candidate_status` IN ('PENDING', 'ACCEPTED', 'DECLINED'))"
        );
        DB::statement(
            'ALTER TABLE `cio_transfer_requests` ADD CONSTRAINT `chk_cio_transfer_identity` CHECK (`old_cio_user_id` <> `candidate_user_id`)'
        );
        DB::statement(
            "ALTER TABLE `cio_transfer_requests` ADD CONSTRAINT `chk_cio_transfer_recovery_reason` CHECK ((`mode` = 'STANDARD' AND `recovery_reason` IS NULL AND `verification_notes` IS NULL) OR (`mode` = 'RECOVERY' AND CHAR_LENGTH(TRIM(`recovery_reason`)) > 0 AND CHAR_LENGTH(TRIM(`verification_notes`)) > 0))"
        );
        DB::statement(
            "ALTER TABLE `cio_transfer_requests` ADD CONSTRAINT `chk_cio_transfer_lifecycle` CHECK (
                (`status` = 'PENDING_CANDIDATE' AND `candidate_status` = 'PENDING' AND `candidate_responded_at` IS NULL AND `decided_by_user_id` IS NULL AND `decided_at` IS NULL AND `decision_reason` IS NULL AND `active_organization_id` = `organization_id`)
                OR (`status` = 'PENDING_ADMIN' AND `candidate_status` = 'ACCEPTED' AND `candidate_responded_at` IS NOT NULL AND `decided_by_user_id` IS NULL AND `decided_at` IS NULL AND `decision_reason` IS NULL AND `active_organization_id` = `organization_id`)
                OR (`status` = 'DECLINED' AND `candidate_status` = 'DECLINED' AND `candidate_responded_at` IS NOT NULL AND CHAR_LENGTH(TRIM(`candidate_response_reason`)) > 0 AND `decided_by_user_id` IS NULL AND `decided_at` IS NULL AND `decision_reason` IS NULL AND `active_organization_id` IS NULL)
                OR (`status` IN ('APPROVED', 'REJECTED') AND `candidate_status` = 'ACCEPTED' AND `candidate_responded_at` IS NOT NULL AND `decided_by_user_id` IS NOT NULL AND `decided_at` IS NOT NULL AND CHAR_LENGTH(TRIM(`decision_reason`)) > 0 AND `active_organization_id` IS NULL)
            )"
        );

        Schema::create('cio_transfer_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cio_transfer_request_id')
                ->constrained('cio_transfer_requests')
                ->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('action', 30);
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->text('reason')->nullable();
            $table->timestamp('occurred_at');

            $table->index(['cio_transfer_request_id', 'occurred_at'], 'cio_transfer_history_time_idx');
        });

        DB::statement(
            "ALTER TABLE `cio_transfer_history` ADD CONSTRAINT `chk_cio_transfer_history_action` CHECK (`action` IN ('REQUESTED', 'RECOVERY_INITIATED', 'CANDIDATE_ACCEPTED', 'CANDIDATE_DECLINED', 'ADMIN_APPROVED', 'ADMIN_REJECTED'))"
        );

        DB::unprepared(
            "CREATE TRIGGER `trg_cio_transfer_history_no_update`
            BEFORE UPDATE ON `cio_transfer_history`
            FOR EACH ROW
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'CIO transfer history is append-only'"
        );

        DB::unprepared(
            "CREATE TRIGGER `trg_cio_transfer_history_no_delete`
            BEFORE DELETE ON `cio_transfer_history`
            FOR EACH ROW
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'CIO transfer history is append-only'"
        );
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS `trg_cio_transfer_history_no_update`');
        DB::unprepared('DROP TRIGGER IF EXISTS `trg_cio_transfer_history_no_delete`');
        Schema::dropIfExists('cio_transfer_history');
        Schema::dropIfExists('cio_transfer_requests');
    }
};
