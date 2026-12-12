<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('user_roles', function (Blueprint $table) {
            $table->dropForeign('user_roles_user_id_foreign');
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('organization_members', function (Blueprint $table) {
            $table->dropForeign('organization_members_user_id_foreign');
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('event_officers', function (Blueprint $table) {
            $table->dropForeign('event_officers_user_id_foreign');
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->dropForeign('registrations_user_id_foreign');
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('check_in_officer_applications', function (Blueprint $table) {
            $table->dropForeign('check_in_officer_applications_user_id_foreign');
            $table->dropForeign('check_in_officer_applications_approved_by_foreign');
            $table->dropForeign('check_in_officer_applications_reviewed_by_foreign');

            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('approved_by')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('reviewed_by')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('check_in_officer_applications', function (Blueprint $table) {
            $table->dropForeign('check_in_officer_applications_user_id_foreign');
            $table->dropForeign('check_in_officer_applications_approved_by_foreign');
            $table->dropForeign('check_in_officer_applications_reviewed_by_foreign');

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('approved_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('reviewed_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->dropForeign('registrations_user_id_foreign');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('event_officers', function (Blueprint $table) {
            $table->dropForeign('event_officers_user_id_foreign');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('organization_members', function (Blueprint $table) {
            $table->dropForeign('organization_members_user_id_foreign');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('user_roles', function (Blueprint $table) {
            $table->dropForeign('user_roles_user_id_foreign');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
