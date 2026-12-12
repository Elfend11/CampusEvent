<?php

namespace Tests\Feature\Organization;

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\CioTransferHistory;
use App\Models\CioTransferRequest;
use App\Models\Event;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use App\Models\UserRoleAssignment;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class CioManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Origin', 'http://localhost:8000');
    }

    private function userWithRole(UserRole $role): User
    {
        $user = User::factory()->create();
        UserRoleAssignment::create(['user_id' => $user->id, 'role' => $role->value]);

        return $user;
    }

    private function organizationWithCio(User $cio, array $attributes = []): Organization
    {
        return Organization::factory()->create([
            ...$attributes,
            'cio_user_id' => $cio->id,
        ]);
    }

    private function startTransfer(
        User $cio,
        Organization $organization,
        User $candidate,
    ): CioTransferRequest {
        $response = $this->actingAs($cio)
            ->postJson("/api/v1/organizations/{$organization->id}/cio-transfers", [
                'candidate_email' => $candidate->email,
                'reason' => 'Peralihan tugas pengelolaan organisasi.',
            ])
            ->assertCreated();

        return CioTransferRequest::query()->findOrFail($response->json('data.id'));
    }

    public function test_cio_profile_and_event_access_uses_cio_user_id_and_blocks_idor(): void
    {
        $cio = $this->userWithRole(UserRole::STUDENT);
        $otherCio = $this->userWithRole(UserRole::STUDENT);
        $own = $this->organizationWithCio($cio);
        $other = $this->organizationWithCio($otherCio);

        $this->actingAs($cio)
            ->getJson('/api/v1/organizations')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id);

        $this->actingAs($cio)
            ->getJson("/api/v1/organizations/{$other->id}")
            ->assertForbidden();

        $this->actingAs($cio)
            ->putJson("/api/v1/organizations/{$other->id}", ['name' => 'IDOR'])
            ->assertForbidden();

        $event = Event::factory()->create([
            'organization_id' => $own->id,
            'status' => EventStatus::DRAFT,
        ]);

        $this->actingAs($cio)
            ->getJson("/api/v1/events/{$event->id}")
            ->assertOk();

        $this->actingAs($otherCio)
            ->getJson("/api/v1/events/{$event->id}")
            ->assertForbidden();

        $this->actingAs($cio)
            ->getJson('/api/v1/events?mine=1')
            ->assertOk()
            ->assertJsonPath('data.0.id', $event->id);
    }

    public function test_legacy_organization_admin_role_and_membership_do_not_grant_cio_access(): void
    {
        $organization = Organization::factory()->create();
        $legacyAdmin = $this->userWithRole(UserRole::ORGANIZATION_ADMIN);
        OrganizationMember::create([
            'organization_id' => $organization->id,
            'user_id' => $legacyAdmin->id,
            'role' => OrganizationMember::ROLE_ADMIN,
        ]);

        $this->actingAs($legacyAdmin)
            ->getJson('/api/v1/organizations')
            ->assertForbidden();

        $event = Event::factory()->create([
            'organization_id' => $organization->id,
            'status' => EventStatus::DRAFT,
        ]);
        $this->actingAs($legacyAdmin)
            ->getJson("/api/v1/events/{$event->id}")
            ->assertForbidden();
    }

    public function test_transfer_requires_candidate_acceptance_and_admin_approval_before_atomic_cio_change(): void
    {
        $oldCio = $this->userWithRole(UserRole::STUDENT);
        $candidate = $this->userWithRole(UserRole::STUDENT);
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);
        $organization = $this->organizationWithCio($oldCio);
        $transfer = $this->startTransfer($oldCio, $organization, $candidate);

        $this->assertSame($oldCio->id, $organization->fresh()->cio_user_id);

        $this->actingAs($candidate)
            ->postJson("/api/v1/cio-transfers/{$transfer->id}/accept")
            ->assertOk()
            ->assertJsonPath('data.status', CioTransferRequest::STATUS_PENDING_ADMIN);

        $this->assertSame($oldCio->id, $organization->fresh()->cio_user_id);

        $this->actingAs($candidate)
            ->postJson("/api/v1/admin/cio-transfers/{$transfer->id}/approve", [
                'reason' => 'Identitas dan persetujuan calon CIO telah diverifikasi.',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->postJson("/api/v1/admin/cio-transfers/{$transfer->id}/approve", [
                'reason' => 'Identitas dan persetujuan calon CIO telah diverifikasi.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', CioTransferRequest::STATUS_APPROVED);

        $this->assertSame($candidate->id, $organization->fresh()->cio_user_id);
        $this->actingAs($oldCio)
            ->getJson("/api/v1/organizations/{$organization->id}")
            ->assertForbidden();
        $this->actingAs($candidate)
            ->getJson("/api/v1/organizations/{$organization->id}")
            ->assertOk();
        $this->assertDatabaseCount('cio_transfer_history', 3);
        $this->assertDatabaseHas('cio_transfer_history', [
            'cio_transfer_request_id' => $transfer->id,
            'action' => 'ADMIN_APPROVED',
            'actor_id' => $admin->id,
        ]);
    }

    public function test_candidate_decline_and_admin_rejection_preserve_the_current_cio(): void
    {
        $oldCio = $this->userWithRole(UserRole::STUDENT);
        $decliningCandidate = $this->userWithRole(UserRole::STUDENT);
        $candidate = $this->userWithRole(UserRole::STUDENT);
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);
        $organization = $this->organizationWithCio($oldCio);

        $declined = $this->startTransfer($oldCio, $organization, $decliningCandidate);
        $this->actingAs($decliningCandidate)
            ->postJson("/api/v1/cio-transfers/{$declined->id}/decline", [
                'reason' => 'Belum dapat mengambil tanggung jawab tersebut.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', CioTransferRequest::STATUS_DECLINED);
        $this->assertSame($oldCio->id, $organization->fresh()->cio_user_id);

        $rejected = $this->startTransfer($oldCio, $organization, $candidate);
        $this->actingAs($candidate)
            ->postJson("/api/v1/cio-transfers/{$rejected->id}/accept")
            ->assertOk();
        $this->actingAs($admin)
            ->postJson("/api/v1/admin/cio-transfers/{$rejected->id}/reject", [
                'reason' => 'Bukti kewenangan calon belum memadai.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', CioTransferRequest::STATUS_REJECTED);
        $this->assertSame($oldCio->id, $organization->fresh()->cio_user_id);

        $this->actingAs($admin)
            ->postJson("/api/v1/admin/cio-transfers/{$rejected->id}/approve", [
                'reason' => 'Keputusan terminal tidak dapat diulang.',
            ])
            ->assertStatus(409);
    }

    public function test_only_one_active_transfer_can_exist_for_an_organization(): void
    {
        $cio = $this->userWithRole(UserRole::STUDENT);
        $firstCandidate = $this->userWithRole(UserRole::STUDENT);
        $secondCandidate = $this->userWithRole(UserRole::STUDENT);
        $organization = $this->organizationWithCio($cio);

        $this->startTransfer($cio, $organization, $firstCandidate);
        $this->actingAs($cio)
            ->postJson("/api/v1/organizations/{$organization->id}/cio-transfers", [
                'candidate_email' => $secondCandidate->email,
            ])
            ->assertStatus(409);

        $this->assertDatabaseCount('cio_transfer_requests', 1);
        $this->assertDatabaseHas('cio_transfer_requests', [
            'organization_id' => $organization->id,
            'active_organization_id' => $organization->id,
        ]);
    }

    public function test_admin_recovery_requires_candidate_acceptance_and_records_verification_audit(): void
    {
        $oldCio = $this->userWithRole(UserRole::STUDENT);
        $candidate = $this->userWithRole(UserRole::STUDENT);
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);
        $organization = $this->organizationWithCio($oldCio);
        $recoveryReason = 'CIO saat ini tidak aktif dan organisasi membutuhkan pengelola.';
        $verificationNotes = 'Kontak melalui email dan nomor terdaftar telah dicoba dua kali.';

        $recovery = $this->actingAs($admin)
            ->postJson("/api/v1/admin/cio-transfers/recovery/{$organization->id}", [
                'candidate_email' => $candidate->email,
                'recovery_reason' => $recoveryReason,
                'verification_notes' => $verificationNotes,
            ])
            ->assertCreated()
            ->assertJsonPath('data.mode', CioTransferRequest::MODE_RECOVERY)
            ->assertJsonPath('data.status', CioTransferRequest::STATUS_PENDING_CANDIDATE);

        $transferId = $recovery->json('data.id');
        $this->assertSame($oldCio->id, $organization->fresh()->cio_user_id);

        foreach ([$oldCio, $candidate] as $participant) {
            $this->actingAs($participant)
                ->getJson('/api/v1/cio-transfers/mine')
                ->assertOk()
                ->assertDontSee($recoveryReason, false)
                ->assertDontSee($verificationNotes, false);
        }

        $this->actingAs($admin)
            ->getJson('/api/v1/admin/cio-transfers')
            ->assertOk()
            ->assertSee($recoveryReason, false)
            ->assertSee($verificationNotes, false);

        $this->actingAs($candidate)
            ->postJson("/api/v1/cio-transfers/{$transferId}/accept")
            ->assertOk();
        $this->actingAs($admin)
            ->postJson("/api/v1/admin/cio-transfers/{$transferId}/approve", [
                'reason' => 'Verifikasi recovery dan penerimaan calon telah diperiksa.',
            ])
            ->assertOk();

        $this->assertSame($candidate->id, $organization->fresh()->cio_user_id);
        $this->assertDatabaseHas('cio_transfer_history', [
            'cio_transfer_request_id' => $transferId,
            'action' => 'RECOVERY_INITIATED',
            'actor_id' => $admin->id,
        ]);
        $this->assertDatabaseHas('cio_transfer_requests', [
            'id' => $transferId,
            'verification_notes' => $verificationNotes,
            'decided_by_user_id' => $admin->id,
        ]);
    }

    public function test_platform_admin_sees_only_transfer_metadata_and_cannot_access_organization_internals(): void
    {
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);
        $cio = $this->userWithRole(UserRole::STUDENT);
        $candidate = $this->userWithRole(UserRole::STUDENT);
        $organization = $this->organizationWithCio($cio);
        $member = User::factory()->create();
        OrganizationMember::create([
            'organization_id' => $organization->id,
            'user_id' => $member->id,
            'role' => OrganizationMember::ROLE_MEMBER,
        ]);
        $transfer = $this->startTransfer($cio, $organization, $candidate);

        $this->actingAs($admin)
            ->getJson('/api/v1/admin/cio-transfers')
            ->assertOk()
            ->assertJsonPath('data.0.id', $transfer->id)
            ->assertJsonMissingPath('data.0.old_cio.email')
            ->assertJsonMissingPath('data.0.candidate.email');

        $this->actingAs($admin)
            ->getJson("/api/v1/organizations/{$organization->id}/members")
            ->assertForbidden();

        $event = Event::factory()->create([
            'organization_id' => $organization->id,
            'status' => EventStatus::DRAFT,
        ]);
        $this->actingAs($admin)
            ->getJson("/api/v1/events/{$event->id}")
            ->assertForbidden();
        $this->actingAs($admin)
            ->getJson("/api/v1/reports/events/{$event->id}")
            ->assertForbidden();
    }

    public function test_cio_transfer_audit_rows_are_append_only(): void
    {
        $cio = $this->userWithRole(UserRole::STUDENT);
        $candidate = $this->userWithRole(UserRole::STUDENT);
        $organization = $this->organizationWithCio($cio);
        $transfer = $this->startTransfer($cio, $organization, $candidate);
        $history = CioTransferHistory::query()->where('cio_transfer_request_id', $transfer->id)->firstOrFail();

        try {
            $history->update(['reason' => 'Audit harus tetap.']);
            $this->fail('CIO transfer history must be immutable.');
        } catch (QueryException) {
            $this->assertDatabaseHas('cio_transfer_history', ['id' => $history->id]);
        }

        try {
            $history->delete();
            $this->fail('CIO transfer history must not be deleted.');
        } catch (QueryException) {
            $this->assertDatabaseHas('cio_transfer_history', ['id' => $history->id]);
        }
    }

    public function test_concurrent_active_transfer_insert_is_rejected_by_unique_scope_key(): void
    {
        $cio = $this->userWithRole(UserRole::STUDENT);
        $firstCandidate = $this->userWithRole(UserRole::STUDENT);
        $secondCandidate = $this->userWithRole(UserRole::STUDENT);
        $organization = $this->organizationWithCio($cio);
        $barrierPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'campusevent-cio-transfer-'.bin2hex(random_bytes(8));

        DB::commit();

        try {
            $worker = <<<'PHP'
                require 'vendor/autoload.php';
                $app = require 'bootstrap/app.php';
                $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
                $barrier = $argv[4];
                $deadline = microtime(true) + 10;
                while (! is_file($barrier) && microtime(true) < $deadline) {
                    usleep(10000);
                }
                if (! is_file($barrier)) {
                    fwrite(STDERR, 'Concurrency barrier timed out.');
                    exit(2);
                }
                try {
                    Illuminate\Support\Facades\DB::table('cio_transfer_requests')->insert([
                        'organization_id' => (int) $argv[1],
                        'old_cio_user_id' => (int) $argv[2],
                        'candidate_user_id' => (int) $argv[3],
                        'requested_by_user_id' => (int) $argv[2],
                        'mode' => 'STANDARD',
                        'status' => 'PENDING_CANDIDATE',
                        'candidate_status' => 'PENDING',
                        'active_organization_id' => (int) $argv[1],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    echo 'created';
                } catch (Illuminate\Database\QueryException) {
                    echo 'conflict';
                }
                PHP;

            $environment = [
                'APP_ENV' => 'testing',
                'DB_CONNECTION' => 'mysql',
                'DB_DATABASE' => 'campusevent_test',
            ];
            $first = new Process([
                PHP_BINARY,
                '-r',
                $worker,
                '--',
                (string) $organization->id,
                (string) $cio->id,
                (string) $firstCandidate->id,
                $barrierPath,
            ], base_path(), $environment);
            $second = new Process([
                PHP_BINARY,
                '-r',
                $worker,
                '--',
                (string) $organization->id,
                (string) $cio->id,
                (string) $secondCandidate->id,
                $barrierPath,
            ], base_path(), $environment);

            $first->start();
            $second->start();
            usleep(300000);
            file_put_contents($barrierPath, 'start');
            $first->wait();
            $second->wait();

            $this->assertSame(0, $first->getExitCode(), $first->getErrorOutput());
            $this->assertSame(0, $second->getExitCode(), $second->getErrorOutput());
            $this->assertEqualsCanonicalizing(
                ['created', 'conflict'],
                [trim($first->getOutput()), trim($second->getOutput())],
            );
            $this->assertSame(
                1,
                DB::table('cio_transfer_requests')
                    ->where('active_organization_id', $organization->id)
                    ->count(),
            );
        } finally {
            if (is_file($barrierPath)) {
                unlink($barrierPath);
            }

            DB::table('cio_transfer_requests')
                ->where('organization_id', $organization->id)
                ->delete();
            DB::table('user_roles')
                ->whereIn('user_id', [$cio->id, $firstCandidate->id, $secondCandidate->id])
                ->delete();
            DB::table('organizations')->where('id', $organization->id)->delete();
            DB::table('users')
                ->whereIn('id', [$cio->id, $firstCandidate->id, $secondCandidate->id])
                ->delete();
        }
    }
}
