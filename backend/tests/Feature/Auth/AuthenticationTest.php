<?php

namespace Tests\Feature\Auth;

use App\Enums\CheckInOfficerApplicationStatus;
use App\Enums\UserRole;
use App\Mail\EmailVerificationCode;
use App\Models\CheckInOfficerApplication;
use App\Models\Organization;
use App\Models\OrganizationCheckInOfficer;
use App\Models\User;
use App\Models\UserRoleAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Origin', 'http://localhost:8000');
    }

    private function userWithRole(UserRole $role, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        UserRoleAssignment::create(['user_id' => $user->id, 'role' => $role->value]);

        return $user;
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = $this->userWithRole(UserRole::STUDENT, [
            'email' => 'student@example.test',
            'password' => 'password',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'student@example.test',
            'password' => 'password',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.roles', ['STUDENT']);

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->create(['email' => 'student@example.test']);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'student@example.test',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('email');
        $this->assertGuest();
    }

    public function test_authenticated_user_can_fetch_own_profile(): void
    {
        $user = $this->userWithRole(UserRole::STUDENT);

        $response = $this->actingAs($user)->getJson('/api/v1/auth/user');

        $response
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.roles', ['STUDENT']);
    }

    public function test_each_portal_role_can_fetch_its_own_profile(): void
    {
        foreach ([
            UserRole::STUDENT,
            UserRole::SUPER_ADMIN,
            UserRole::CHECK_IN_OFFICER,
        ] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)
                ->getJson('/api/v1/profile')
                ->assertOk()
                ->assertJsonPath('data.id', $user->id)
                ->assertJsonPath('data.email', $user->email)
                ->assertJsonPath('data.roles', [$role->value]);
        }
    }

    public function test_guest_cannot_fetch_profile(): void
    {
        $this->getJson('/api/v1/auth/user')->assertUnauthorized();
    }

    public function test_user_can_logout(): void
    {
        $user = $this->userWithRole(UserRole::STUDENT);

        $this->actingAs($user)->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->assertGuest('web');
    }

    public function test_student_can_register_account_without_being_logged_in(): void
    {
        Mail::fake();

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Mahasiswa Baru',
            'email' => 'mahasiswa.baru@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.email', 'mahasiswa.baru@example.test')
            ->assertJsonPath('data.requires_email_verification', true)
            ->assertJsonPath('data.email_sent', true);

        $user = User::where('email', 'mahasiswa.baru@example.test')->firstOrFail();

        $this->assertGuest();
        $this->assertNull($user->email_verified_at);
        $this->assertTrue(Hash::check('Password123!', $user->password));
        $this->assertNotSame('Password123!', $user->password);
        $this->assertDatabaseHas('user_roles', [
            'user_id' => $user->id,
            'role' => UserRole::STUDENT->value,
        ]);
        $this->assertDatabaseHas('email_verification_codes', [
            'user_id' => $user->id,
            'attempts' => 0,
        ]);
        Mail::assertSent(EmailVerificationCode::class, 1);
    }

    public function test_registration_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'sudah.ada@example.test']);

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Mahasiswa Ganda',
            'email' => 'sudah.ada@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');

        $this->assertSame(1, User::where('email', 'sudah.ada@example.test')->count());
    }

    public function test_registration_validates_password_confirmation(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Mahasiswa Salah',
            'email' => 'salah@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password456!',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'salah@example.test']);
    }

    public function test_registration_ignores_roles_sent_by_frontend(): void
    {
        Mail::fake();

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Mahasiswa Nakal',
            'email' => 'nakal@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'roles' => [UserRole::SUPER_ADMIN->value],
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.email', 'nakal@example.test');

        $user = User::where('email', 'nakal@example.test')->firstOrFail();
        $this->assertFalse($user->hasRole(UserRole::SUPER_ADMIN));
        $this->assertTrue($user->hasRole(UserRole::STUDENT));
    }

    public function test_student_account_returns_student_role(): void
    {
        $user = $this->userWithRole(UserRole::STUDENT, ['email' => 'multi@example.test']);

        $response = $this->actingAs($user)->getJson('/api/v1/auth/user');

        $response->assertOk();
        $this->assertEqualsCanonicalizing(
            ['STUDENT'],
            $response->json('data.roles'),
        );
    }

    public function test_officer_registration_creates_pending_application_without_role(): void
    {
        Mail::fake();

        $organization = Organization::factory()->create();

        $response = $this->postJson('/api/v1/auth/register/officer', [
            'name' => 'Petugas Baru',
            'email' => 'petugas.baru@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'organization_id' => $organization->id,
            'roles' => [UserRole::SUPER_ADMIN->value],
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.email', 'petugas.baru@example.test')
            ->assertJsonPath('data.account_type', 'CHECK_IN_OFFICER')
            ->assertJsonPath('data.application_status', 'PENDING')
            ->assertJsonPath('data.organization.id', $organization->id)
            ->assertJsonPath('data.requires_email_verification', true)
            ->assertJsonPath('data.email_sent', true);

        $user = User::where('email', 'petugas.baru@example.test')->firstOrFail();

        $this->assertGuest();
        $this->assertNull($user->email_verified_at);
        $this->assertSame(0, $user->roles()->count());
        $this->assertDatabaseHas('check_in_officer_applications', [
            'user_id' => $user->id,
            'organization_id' => $organization->id,
            'status' => 'PENDING',
        ]);
        $this->assertDatabaseHas('email_verification_codes', [
            'user_id' => $user->id,
            'attempts' => 0,
        ]);
        Mail::assertSent(EmailVerificationCode::class, 1);
    }

    public function test_officer_registration_rejects_inactive_organization(): void
    {
        Mail::fake();

        $organization = Organization::factory()->create([
            'status' => Organization::STATUS_INACTIVE,
        ]);

        $this->postJson('/api/v1/auth/register/officer', [
            'name' => 'Petugas Baru',
            'email' => 'petugas.inactive@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'organization_id' => $organization->id,
        ])->assertStatus(409);

        $this->assertDatabaseMissing('users', ['email' => 'petugas.inactive@example.test']);
    }

    public function test_officer_registration_rejects_organization_with_active_officer(): void
    {
        Mail::fake();

        $organization = Organization::factory()->create();
        $existingOfficer = $this->userWithRole(UserRole::CHECK_IN_OFFICER);
        $application = CheckInOfficerApplication::create([
            'organization_id' => $organization->id,
            'user_id' => $existingOfficer->id,
            'status' => CheckInOfficerApplicationStatus::APPROVED,
        ]);
        OrganizationCheckInOfficer::create([
            'organization_id' => $organization->id,
            'user_id' => $existingOfficer->id,
            'application_id' => $application->id,
            'approved_by' => $existingOfficer->id,
            'approved_at' => now(),
        ]);

        $this->postJson('/api/v1/auth/register/officer', [
            'name' => 'Petugas Kedua',
            'email' => 'petugas.kedua@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'organization_id' => $organization->id,
        ])->assertStatus(409);

        $this->assertDatabaseMissing('users', ['email' => 'petugas.kedua@example.test']);
    }

    public function test_pending_officer_cannot_login_until_approved(): void
    {
        $organization = Organization::factory()->create();
        $user = User::factory()->create([
            'email' => 'petugas.pending@example.test',
            'password' => 'password',
        ]);
        $application = CheckInOfficerApplication::create([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'status' => CheckInOfficerApplicationStatus::PENDING,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'petugas.pending@example.test',
            'password' => 'password',
        ]);

        $response
            ->assertStatus(403)
            ->assertJsonPath('code', 'CIO_PENDING')
            ->assertJsonPath('data.application_status', 'PENDING')
            ->assertJsonPath('data.organization.id', $organization->id);

        $this->assertGuest();

        $user->roles()->create(['role' => UserRole::CHECK_IN_OFFICER->value]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'petugas.pending@example.test',
            'password' => 'password',
        ])
            ->assertStatus(403)
            ->assertJsonPath('code', 'CIO_PENDING');

        $this->assertGuest();

        $this->actingAs($user)
            ->getJson('/api/v1/officer/dashboard')
            ->assertForbidden();

        $this->actingAs($user)
            ->getJson('/api/v1/check-in/history')
            ->assertForbidden();

        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);

        $this->actingAs($admin)
            ->postJson("/api/v1/check-in/officer-applications/{$application->id}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'APPROVED');

        $this->postJson('/api/v1/auth/login', [
            'email' => 'petugas.pending@example.test',
            'password' => 'password',
        ])
            ->assertOk()
            ->assertJsonPath('data.roles', ['CHECK_IN_OFFICER']);

        $this->actingAs($user)
            ->getJson('/api/v1/officer/dashboard')
            ->assertOk()
            ->assertJsonPath('data.status', 'APPROVED');
    }

    public function test_rejected_officer_cannot_login(): void
    {
        $organization = Organization::factory()->create();
        $user = User::factory()->create([
            'email' => 'petugas.rejected@example.test',
            'password' => 'password',
        ]);
        CheckInOfficerApplication::create([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'status' => CheckInOfficerApplicationStatus::REJECTED,
        ]);
        $user->roles()->create(['role' => UserRole::CHECK_IN_OFFICER->value]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'petugas.rejected@example.test',
            'password' => 'password',
        ])
            ->assertStatus(403)
            ->assertJsonPath('code', 'CIO_REJECTED');

        $this->assertGuest();
    }

    public function test_disabled_officer_cannot_login(): void
    {
        $organization = Organization::factory()->create();
        $user = User::factory()->create([
            'email' => 'petugas.disabled@example.test',
            'password' => 'password',
        ]);
        CheckInOfficerApplication::create([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'status' => CheckInOfficerApplicationStatus::DISABLED,
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'petugas.disabled@example.test',
            'password' => 'password',
        ])
            ->assertStatus(403)
            ->assertJsonPath('code', 'CIO_DISABLED');

        $this->assertGuest();
    }

    public function test_disabled_officer_with_role_can_view_history_but_cannot_scan(): void
    {
        $organization = Organization::factory()->create();
        $user = $this->userWithRole(UserRole::CHECK_IN_OFFICER, [
            'email' => 'petugas.disabled.with-role@example.test',
            'password' => 'password',
        ]);
        CheckInOfficerApplication::create([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'status' => CheckInOfficerApplicationStatus::DISABLED,
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'petugas.disabled.with-role@example.test',
            'password' => 'password',
        ])->assertOk();

        $this->assertAuthenticatedAs($user);

        $this->getJson('/api/v1/officer/dashboard')
            ->assertOk()
            ->assertJsonPath('data.active', false);

        $this->getJson('/api/v1/check-in/history')->assertOk();
        $this->getJson('/api/v1/check-in/events')->assertForbidden();
    }

    public function test_student_with_officer_application_can_still_login(): void
    {
        $organization = Organization::factory()->create();
        $student = $this->userWithRole(UserRole::STUDENT, [
            'email' => 'mahasiswa.petugas@example.test',
            'password' => 'password',
        ]);
        CheckInOfficerApplication::create([
            'organization_id' => $organization->id,
            'user_id' => $student->id,
            'status' => CheckInOfficerApplicationStatus::PENDING,
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'mahasiswa.petugas@example.test',
            'password' => 'password',
        ])
            ->assertOk()
            ->assertJsonPath('data.roles', ['STUDENT']);

        $this->assertAuthenticatedAs($student);
    }
}
