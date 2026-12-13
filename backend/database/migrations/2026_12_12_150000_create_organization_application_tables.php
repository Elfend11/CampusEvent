<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_identity_keys', function (Blueprint $table) {
            $table->string('identity_key', 64)->primary();
            $table->string('type', 20);
            $table->string('normalized_name', 255);
            $table->string('normalized_institution', 255)->nullable();
            $table->foreignId('approved_organization_id')
                ->nullable()
                ->constrained('organizations')
                ->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('organization_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_organization_id')
                ->nullable()
                ->constrained('organizations')
                ->restrictOnDelete();
            $table->string('name', 255);
            $table->string('type', 20);
            $table->string('status', 20)->default('PENDING');
            $table->text('description');
            $table->string('category', 120);
            $table->string('representative_name', 255);
            $table->string('representative_position', 255);
            $table->string('representative_email', 255)->nullable();
            $table->string('representative_phone', 50)->nullable();
            $table->string('institution', 255)->nullable();
            $table->string('social_link', 2048)->nullable();
            $table->string('normalized_name', 255);
            $table->string('normalized_institution', 255)->nullable();
            $table->string('identity_key', 64);
            $table->string('pending_identity_key', 64)->nullable()->unique();
            $table->text('decision_reason')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->foreign('identity_key')
                ->references('identity_key')
                ->on('organization_identity_keys')
                ->restrictOnDelete();
            $table->index(['status', 'created_at'], 'org_applications_review_queue_index');
            $table->index(['identity_key', 'created_at'], 'org_applications_identity_history_index');
        });

        DB::statement(
            "ALTER TABLE `organization_identity_keys`
            ADD CONSTRAINT `chk_org_identity_key_type`
            CHECK (`type` IN ('FORMAL', 'COMMUNITY'))"
        );

        DB::statement(
            "ALTER TABLE `organization_applications`
            ADD CONSTRAINT `chk_org_app_type`
            CHECK (`type` IN ('FORMAL', 'COMMUNITY'))"
        );
        DB::statement(
            "ALTER TABLE `organization_applications`
            ADD CONSTRAINT `chk_org_app_status`
            CHECK (`status` IN ('PENDING', 'APPROVED', 'REJECTED'))"
        );
        DB::statement(
            "ALTER TABLE `organization_applications`
            ADD CONSTRAINT `chk_org_app_formal_institution`
            CHECK (`type` <> 'FORMAL' OR (`institution` IS NOT NULL AND `normalized_institution` IS NOT NULL))"
        );
        DB::statement(
            "ALTER TABLE `organization_applications`
            ADD CONSTRAINT `chk_org_app_identity_state`
            CHECK (
                `identity_key` IS NOT NULL
                AND (
                    (`status` = 'PENDING'
                        AND `pending_identity_key` IS NOT NULL
                        AND `pending_identity_key` = `identity_key`)
                    OR
                    (`status` IN ('APPROVED', 'REJECTED')
                        AND `pending_identity_key` IS NULL)
                )
            )"
        );
        DB::statement(
            "ALTER TABLE `organization_applications`
            ADD CONSTRAINT `chk_org_app_decision_state`
            CHECK (
                (`status` = 'PENDING'
                    AND `reviewed_by` IS NULL
                    AND `decided_at` IS NULL
                    AND `decision_reason` IS NULL
                    AND `approved_organization_id` IS NULL)
                OR
                (`status` = 'APPROVED'
                    AND `reviewed_by` IS NOT NULL
                    AND `decided_at` IS NOT NULL
                    AND `decision_reason` IS NOT NULL
                    AND `approved_organization_id` IS NOT NULL)
                OR
                (`status` = 'REJECTED'
                    AND `reviewed_by` IS NOT NULL
                    AND `decided_at` IS NOT NULL
                    AND `decision_reason` IS NOT NULL
                    AND `approved_organization_id` IS NULL)
            )"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_applications');
        Schema::dropIfExists('organization_identity_keys');
    }
};
