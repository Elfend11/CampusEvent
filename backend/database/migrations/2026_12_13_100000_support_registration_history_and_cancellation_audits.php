<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropUnique('registrations_event_id_user_id_unique');
            $table->unsignedBigInteger('active_user_id')
                ->nullable()
                ->virtualAs("CASE WHEN status IN ('PENDING', 'CONFIRMED') THEN user_id ELSE NULL END");
            $table->unique(
                ['event_id', 'active_user_id'],
                'registrations_event_active_user_unique',
            );
        });

        Schema::create('registration_cancellation_audits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('registration_id');
            $table->unsignedBigInteger('event_id');
            $table->unsignedBigInteger('actor_id');
            $table->string('actor_context', 32);
            $table->string('reason', 1000);
            $table->json('context');
            $table->timestamp('occurred_at');

            $table->unique('registration_id');
            $table->index(['event_id', 'occurred_at']);
        });

        DB::unprepared(
            "CREATE TRIGGER `trg_registration_cancellation_audits_no_update`
            BEFORE UPDATE ON `registration_cancellation_audits`
            FOR EACH ROW
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Registration cancellation audits are append-only'"
        );

        DB::unprepared(
            "CREATE TRIGGER `trg_registration_cancellation_audits_no_delete`
            BEFORE DELETE ON `registration_cancellation_audits`
            FOR EACH ROW
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Registration cancellation audits are append-only'"
        );
    }

    public function down(): void
    {
        $duplicateHistoryExists = DB::table('registrations')
            ->select(['event_id', 'user_id'])
            ->groupBy('event_id', 'user_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($duplicateHistoryExists) {
            throw new RuntimeException(
                'Cannot restore one-registration-per-user uniqueness while terminal history rows exist.',
            );
        }

        DB::unprepared('DROP TRIGGER IF EXISTS `trg_registration_cancellation_audits_no_update`');
        DB::unprepared('DROP TRIGGER IF EXISTS `trg_registration_cancellation_audits_no_delete`');
        Schema::dropIfExists('registration_cancellation_audits');

        Schema::table('registrations', function (Blueprint $table) {
            $table->dropUnique('registrations_event_active_user_unique');
            $table->dropColumn('active_user_id');
            $table->unique(['event_id', 'user_id']);
        });
    }
};
