<?php

namespace Tests\Feature\Organization;

use App\Enums\UserRole;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use App\Models\UserRoleAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationManagementTest extends TestCase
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

    private function cioOf(Organization $organization): User
    {
        $user = $this->userWithRole(UserRole::STUDENT);
        $organization->cio_user_id = $user->id;
        $organization->save();

        return $user;
    }

    public function test_super_admin_cannot_create_organization_without_an_approved_application(): void
    {
        $superAdmin = $this->userWithRole(UserRole::SUPER_ADMIN);

        $response = $this->actingAs($superAdmin)->postJson('/api/v1/organizations', [
            'name' => 'Himpunan Mahasiswa Informatika',
            'type' => 'HMPS',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('organizations', ['name' => 'Himpunan Mahasiswa Informatika']);
    }

    public function test_organization_admin_cannot_create_organization(): void
    {
        $organization = Organization::factory()->create();
        $admin = $this->cioOf($organization);

        $this->actingAs($admin)->postJson('/api/v1/organizations', [
            'name' => 'Organisasi Baru',
            'type' => 'UKM',
        ])->assertForbidden();
    }

    public function test_cio_only_sees_assigned_organizations(): void
    {
        $own = Organization::factory()->create(['name' => 'Organisasi Sendiri']);
        $other = Organization::factory()->create(['name' => 'Organisasi Lain']);
        $admin = $this->cioOf($own);

        $response = $this->actingAs($admin)->getJson('/api/v1/organizations');

        $response->assertOk();
        $names = collect($response->json('data'))->pluck('name');

        $this->assertTrue($names->contains('Organisasi Sendiri'));
        $this->assertFalse($names->contains('Organisasi Lain'));
    }

    public function test_organization_list_exposes_cio_name_without_email(): void
    {
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);
        $cio = User::factory()->create([
            'name' => 'Nama CIO',
            'email' => 'private-cio@example.test',
        ]);
        Organization::factory()->create(['cio_user_id' => $cio->id]);

        $this->actingAs($admin)
            ->getJson('/api/v1/organizations')
            ->assertOk()
            ->assertJsonPath('data.0.cio.name', 'Nama CIO')
            ->assertJsonMissingPath('data.0.cio.email');
    }

    public function test_cio_can_update_own_organization(): void
    {
        $organization = Organization::factory()->create(['name' => 'Nama Lama']);
        $admin = $this->cioOf($organization);

        $this->actingAs($admin)
            ->putJson("/api/v1/organizations/{$organization->id}", ['name' => 'Nama Baru'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Nama Baru');
    }

    public function test_cio_cannot_update_another_organization(): void
    {
        $own = Organization::factory()->create();
        $other = Organization::factory()->create(['name' => 'Tidak Boleh']);
        $admin = $this->cioOf($own);

        $this->actingAs($admin)
            ->putJson("/api/v1/organizations/{$other->id}", ['name' => 'Diubah'])
            ->assertForbidden();

        $this->assertDatabaseHas('organizations', ['id' => $other->id, 'name' => 'Tidak Boleh']);
    }

    public function test_super_admin_cannot_access_organization_members(): void
    {
        $superAdmin = $this->userWithRole(UserRole::SUPER_ADMIN);
        $organization = Organization::factory()->create();
        $member = User::factory()->create();

        $this->actingAs($superAdmin)
            ->getJson("/api/v1/organizations/{$organization->id}/members")
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->postJson("/api/v1/organizations/{$organization->id}/members", [
                'user_id' => $member->id,
                'role' => OrganizationMember::ROLE_MEMBER,
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('organization_members', [
            'organization_id' => $organization->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_duplicate_member_is_rejected(): void
    {
        $organization = Organization::factory()->create();
        $admin = $this->cioOf($organization);
        $member = User::factory()->create();

        OrganizationMember::create([
            'organization_id' => $organization->id,
            'user_id' => $member->id,
            'role' => OrganizationMember::ROLE_MEMBER,
        ]);

        $this->actingAs($admin)
            ->postJson("/api/v1/organizations/{$organization->id}/members", [
                'user_id' => $member->id,
                'role' => OrganizationMember::ROLE_MEMBER,
            ])
            ->assertStatus(422);
    }

    public function test_cio_can_manage_members_of_own_organization(): void
    {
        $organization = Organization::factory()->create();
        $admin = $this->cioOf($organization);
        $member = User::factory()->create();

        $this->actingAs($admin)
            ->postJson("/api/v1/organizations/{$organization->id}/members", [
                'user_id' => $member->id,
                'role' => OrganizationMember::ROLE_MEMBER,
            ])
            ->assertCreated();

        $this->actingAs($admin)
            ->deleteJson("/api/v1/organizations/{$organization->id}/members/{$member->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('organization_members', [
            'organization_id' => $organization->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_student_cannot_access_organization_management(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);

        $this->actingAs($student)->getJson('/api/v1/organizations')->assertForbidden();
    }

    public function test_organization_admin_cannot_rename_organization_to_an_existing_name(): void
    {
        $organization = Organization::factory()->create();
        $admin = $this->cioOf($organization);
        Organization::factory()->create(['name' => 'Organisasi Unik']);

        $this->actingAs($admin)
            ->putJson("/api/v1/organizations/{$organization->id}", [
                'name' => 'Organisasi Unik',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');
    }

    public function test_admin_status_change_is_audited_and_same_status_retry_is_idempotent(): void
    {
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);
        $organization = Organization::factory()->create();
        $payload = [
            'status' => Organization::STATUS_INACTIVE,
            'reason' => 'Operasional dihentikan sementara.',
        ];

        $this->actingAs($admin)
            ->patchJson("/api/v1/organizations/{$organization->id}/status", $payload)
            ->assertOk()
            ->assertJsonPath('data.status', Organization::STATUS_INACTIVE)
            ->assertJsonMissingPath('data.members');

        $this->actingAs($admin)
            ->patchJson("/api/v1/organizations/{$organization->id}/status", $payload)
            ->assertOk();

        $this->actingAs($admin)
            ->patchJson("/api/v1/organizations/{$organization->id}/status", [
                'status' => Organization::STATUS_SUSPENDED,
                'reason' => 'Membutuhkan pemeriksaan lanjutan.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', Organization::STATUS_SUSPENDED);

        $this->assertDatabaseCount('organization_status_history', 2);
        $this->assertDatabaseHas('organization_status_history', [
            'organization_id' => $organization->id,
            'actor_id' => $admin->id,
            'old_status' => Organization::STATUS_ACTIVE,
            'new_status' => Organization::STATUS_INACTIVE,
            'reason' => $payload['reason'],
        ]);
        $this->assertDatabaseHas('organization_status_history', [
            'organization_id' => $organization->id,
            'actor_id' => $admin->id,
            'old_status' => Organization::STATUS_INACTIVE,
            'new_status' => Organization::STATUS_SUSPENDED,
            'reason' => 'Membutuhkan pemeriksaan lanjutan.',
        ]);
    }

    public function test_status_change_requires_a_supported_status_and_reason(): void
    {
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);
        $organization = Organization::factory()->create();

        $this->actingAs($admin)
            ->patchJson("/api/v1/organizations/{$organization->id}/status", [
                'status' => 'ARCHIVED',
                'reason' => 'Sudah selesai.',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->actingAs($admin)
            ->patchJson("/api/v1/organizations/{$organization->id}/status", [
                'status' => Organization::STATUS_SUSPENDED,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');

        $this->assertDatabaseCount('organization_status_history', 0);
    }

    public function test_only_platform_admin_can_change_organization_status(): void
    {
        $organization = Organization::factory()->create();
        $organizationAdmin = $this->userWithRole(UserRole::ORGANIZATION_ADMIN);
        $cio = $this->cioOf($organization);
        $student = $this->userWithRole(UserRole::STUDENT);
        $staff = $this->userWithRole(UserRole::CHECK_IN_OFFICER);

        foreach ([$organizationAdmin, $cio, $student, $staff] as $user) {
            $this->actingAs($user)
                ->patchJson("/api/v1/organizations/{$organization->id}/status", [
                    'status' => Organization::STATUS_SUSPENDED,
                    'reason' => 'Perubahan tidak berwenang.',
                ])
                ->assertForbidden();
        }

        $this->assertSame(Organization::STATUS_ACTIVE, $organization->fresh()->status);
        $this->assertDatabaseCount('organization_status_history', 0);
    }

    public function test_platform_admin_does_not_receive_cio_email_in_organization_metadata(): void
    {
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);
        $cio = User::factory()->create(['email' => 'private-cio@example.test']);
        $organization = Organization::factory()->create(['cio_user_id' => $cio->id]);

        $this->actingAs($admin)
            ->getJson("/api/v1/organizations/{$organization->id}")
            ->assertOk()
            ->assertJsonMissingPath('data.cio.email');
    }

    public function test_platform_admin_sees_only_organization_metadata_and_cannot_edit_it_generically(): void
    {
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);
        $organization = Organization::factory()->create();
        $member = User::factory()->create();
        OrganizationMember::create([
            'organization_id' => $organization->id,
            'user_id' => $member->id,
            'role' => OrganizationMember::ROLE_MEMBER,
        ]);

        $this->actingAs($admin)
            ->getJson("/api/v1/organizations/{$organization->id}")
            ->assertOk()
            ->assertJsonPath('data.members_count', 1)
            ->assertJsonMissingPath('data.members');

        $this->actingAs($admin)
            ->putJson("/api/v1/organizations/{$organization->id}", ['name' => 'Tidak Diubah'])
            ->assertForbidden();

        $this->actingAs($admin)
            ->putJson("/api/v1/organizations/{$organization->id}", [
                'status' => Organization::STATUS_INACTIVE,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->assertDatabaseHas('organizations', [
            'id' => $organization->id,
            'name' => $organization->name,
            'cio_user_id' => null,
        ]);
    }
}
