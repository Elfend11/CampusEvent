<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_officers', function (Blueprint $table) {
            $table->dropForeign('event_officers_event_id_foreign');
            $table->foreignId('invited_by')->nullable()->after('user_id')
                ->constrained('users')->restrictOnDelete();
            $table->string('status', 20)->default('REVOKED')->after('invited_by');
            $table->timestamp('expires_at')->nullable()->after('status');
            $table->foreign('event_id')->references('id')->on('events')->restrictOnDelete();
            $table->index(['user_id', 'status'], 'event_officers_user_status_idx');
            $table->index(['status', 'expires_at'], 'event_officers_status_expiry_idx');
        });

        DB::statement(
            "ALTER TABLE `event_officers` ADD CONSTRAINT `chk_event_officers_status` CHECK (`status` IN ('PENDING', 'ACCEPTED', 'REJECTED', 'REVOKED', 'EXPIRED'))"
        );
        DB::statement(
            "ALTER TABLE `event_officers` ADD CONSTRAINT `chk_event_officers_pending_expiry` CHECK (`status` <> 'PENDING' OR `expires_at` IS NOT NULL)"
        );

        Schema::create('staff_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_officer_id')->constrained('event_officers')->restrictOnDelete();
            $table->foreignId('invited_by')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('invitation_number');
            $table->string('status', 20);
            $table->timestamp('expires_at');
            $table->timestamp('responded_at')->nullable();
            $table->text('response_reason')->nullable();
            $table->timestamps();

            $table->unique(
                ['event_officer_id', 'invitation_number'],
                'staff_invitations_assignment_number_uq',
            );
            $table->index(['status', 'expires_at'], 'staff_invitations_status_expiry_idx');
        });

        DB::statement(
            "ALTER TABLE `staff_invitations` ADD CONSTRAINT `chk_staff_invitations_status` CHECK (`status` IN ('PENDING', 'ACCEPTED', 'REJECTED', 'REVOKED', 'EXPIRED'))"
        );
        DB::statement(
            'ALTER TABLE `staff_invitations` ADD CONSTRAINT `chk_staff_invitations_number` CHECK (`invitation_number` > 0)'
        );
        DB::statement(
            "ALTER TABLE `staff_invitations` ADD CONSTRAINT `chk_staff_invitations_response` CHECK ((`status` = 'PENDING' AND `responded_at` IS NULL) OR (`status` <> 'PENDING' AND `responded_at` IS NOT NULL))"
        );

        Schema::create('staff_assignment_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_officer_id')->constrained('event_officers')->restrictOnDelete();
            $table->foreignId('staff_invitation_id')->nullable()
                ->constrained('staff_invitations')->restrictOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('action', 30);
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->text('reason')->nullable();
            $table->timestamp('occurred_at');

            $table->index(['event_officer_id', 'occurred_at'], 'staff_assignment_history_time_idx');
        });

        DB::statement(
            "ALTER TABLE `staff_assignment_history` ADD CONSTRAINT `chk_staff_assignment_history_action` CHECK (`action` IN ('INVITED', 'REINVITED', 'ACCEPTED', 'REJECTED', 'EXPIRED', 'REVOKED', 'EVENT_CANCELLED'))"
        );

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        DB::unprepared(
            "CREATE TRIGGER `trg_staff_assignment_history_no_update`
            BEFORE UPDATE ON `staff_assignment_history`
            FOR EACH ROW
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Staff assignment history is append-only'"
        );
        DB::unprepared(
            "CREATE TRIGGER `trg_staff_assignment_history_no_delete`
            BEFORE DELETE ON `staff_assignment_history`
            FOR EACH ROW
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Staff assignment history is append-only'"
        );
        DB::unprepared(
            "CREATE TRIGGER `trg_staff_invitations_no_delete`
            BEFORE DELETE ON `staff_invitations`
            FOR EACH ROW
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Staff invitations are historical records'"
        );
        DB::unprepared(
            "CREATE TRIGGER `trg_staff_invitations_terminal_immutable`
            BEFORE UPDATE ON `staff_invitations`
            FOR EACH ROW
            BEGIN
                IF OLD.status IN ('REJECTED', 'REVOKED', 'EXPIRED') THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Terminal staff invitations are immutable';
                END IF;
            END"
        );
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS `trg_staff_assignment_history_no_update`');
        DB::unprepared('DROP TRIGGER IF EXISTS `trg_staff_assignment_history_no_delete`');
        DB::unprepared('DROP TRIGGER IF EXISTS `trg_staff_invitations_no_delete`');
        DB::unprepared('DROP TRIGGER IF EXISTS `trg_staff_invitations_terminal_immutable`');

        Schema::dropIfExists('notifications');
        Schema::dropIfExists('staff_assignment_history');
        Schema::dropIfExists('staff_invitations');

        DB::statement('ALTER TABLE `event_officers` DROP CHECK `chk_event_officers_status`');
        DB::statement('ALTER TABLE `event_officers` DROP CHECK `chk_event_officers_pending_expiry`');

        Schema::table('event_officers', function (Blueprint $table) {
            $table->dropIndex('event_officers_user_status_idx');
            $table->dropIndex('event_officers_status_expiry_idx');
            $table->dropForeign('event_officers_event_id_foreign');
            $table->dropForeign('event_officers_invited_by_foreign');
            $table->dropColumn(['invited_by', 'status', 'expires_at']);
            $table->foreign('event_id')->references('id')->on('events')->cascadeOnDelete();
        });
    }
};
