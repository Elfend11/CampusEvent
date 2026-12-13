<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('pending_email')->nullable()->after('email');
            $table->string('email_reservation_key')
                ->virtualAs('COALESCE(pending_email, email)');
            $table->unique('email_reservation_key', 'users_email_reservation_key_unique');
        });

        Schema::create('email_change_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at')->index();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (DB::table('users')->whereNotNull('pending_email')->exists()) {
            throw new RuntimeException(
                'Cannot remove email-change support while pending email requests exist.',
            );
        }

        Schema::dropIfExists('email_change_codes');

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_email_reservation_key_unique');
            $table->dropColumn(['email_reservation_key', 'pending_email']);
        });
    }
};
