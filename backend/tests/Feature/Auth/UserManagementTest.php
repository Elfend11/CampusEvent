<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\Ticket;
use App\Models\User;
use App\Models\UserRoleAssignment;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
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

    public function test_super_admin_cannot_list_or_view_individual_users(): void
    {
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);
        $user = User::factory()->create();

        $this->actingAs($admin)
            ->getJson('/api/v1/users')
            ->assertForbidden();

        $this->actingAs($admin)
            ->getJson("/api/v1/users/{$user->id}")
            ->assertForbidden();
    }

    public function test_super_admin_cannot_create_user_through_user_management(): void
    {
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);

        $response = $this->actingAs($admin)->postJson('/api/v1/users', [
            'name' => 'Akun Dilarang',
            'email' => 'officer@example.test',
            'password' => 'password123',
            'roles' => ['STUDENT'],
        ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'officer@example.test']);
    }

    public function test_super_admin_cannot_assign_administrator_role_through_user_management(): void
    {
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);
        $user = $this->userWithRole(UserRole::STUDENT);

        $response = $this->actingAs($admin)->putJson("/api/v1/users/{$user->id}/roles", [
            'roles' => ['ORGANIZATION_ADMIN'],
        ]);

        $response->assertForbidden();
        $this->assertDatabaseHas('user_roles', [
            'user_id' => $user->id,
            'role' => 'STUDENT',
        ]);
    }

    public function test_super_admin_cannot_assign_check_in_officer_role_without_approval(): void
    {
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);
        $user = $this->userWithRole(UserRole::STUDENT);

        $response = $this->actingAs($admin)->putJson("/api/v1/users/{$user->id}/roles", [
            'roles' => ['CHECK_IN_OFFICER'],
        ]);

        $response->assertForbidden();
        $this->assertDatabaseHas('user_roles', [
            'user_id' => $user->id,
            'role' => UserRole::STUDENT->value,
        ]);
        $this->assertDatabaseMissing('user_roles', [
            'user_id' => $user->id,
            'role' => UserRole::CHECK_IN_OFFICER->value,
        ]);
    }

    public function test_super_admin_cannot_change_individual_user_roles(): void
    {
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);
        $user = $this->userWithRole(UserRole::STUDENT);

        $this->actingAs($admin)
            ->putJson("/api/v1/users/{$user->id}/roles", ['roles' => ['STUDENT']])
            ->assertForbidden();

        $this->assertDatabaseHas('user_roles', [
            'user_id' => $user->id,
            'role' => UserRole::STUDENT->value,
        ]);
    }

    public function test_student_cannot_manage_users(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);

        $this->actingAs($student)->getJson('/api/v1/users')->assertForbidden();
        $this->actingAs($student)->postJson('/api/v1/users', [])->assertForbidden();
    }

    public function test_organization_admin_cannot_manage_platform_users(): void
    {
        $organizationAdmin = $this->userWithRole(UserRole::ORGANIZATION_ADMIN);

        $this->actingAs($organizationAdmin)->getJson('/api/v1/users')->assertForbidden();
    }

    public function test_user_creation_is_forbidden_even_for_invalid_payloads(): void
    {
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);

        $response = $this->actingAs($admin)->postJson('/api/v1/users', [
            'name' => 'Invalid Role',
            'email' => 'invalid@example.test',
            'password' => 'password123',
            'roles' => ['NOT_A_ROLE'],
        ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'invalid@example.test']);
    }

    public function test_super_admin_cannot_bypass_verified_email_change_through_user_management(): void
    {
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);
        $user = $this->userWithRole(UserRole::STUDENT);
        $originalEmail = $user->email;

        $this->actingAs($admin)
            ->putJson("/api/v1/users/{$user->id}", [
                'email' => 'direct-change@example.test',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => $originalEmail,
        ]);
    }

    public function test_super_admin_cannot_delete_own_account(): void
    {
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);

        $this->actingAs($admin)
            ->deleteJson("/api/v1/users/{$admin->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_cannot_update_or_delete_individual_user_data(): void
    {
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);
        $user = $this->userWithRole(UserRole::STUDENT);
        $registration = Registration::factory()->confirmed()->create(['user_id' => $user->id]);
        $payment = Payment::factory()->paid()->create(['registration_id' => $registration->id]);
        $ticket = Ticket::factory()->create(['registration_id' => $registration->id]);
        $attendance = Attendance::factory()->create([
            'ticket_id' => $ticket->id,
            'officer_id' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->putJson("/api/v1/users/{$user->id}", ['name' => 'Changed'])
            ->assertForbidden();

        $this->actingAs($admin)
            ->deleteJson("/api/v1/users/{$user->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => $user->name]);
        $this->assertDatabaseHas('user_roles', ['user_id' => $user->id, 'role' => UserRole::STUDENT->value]);
        $this->assertDatabaseHas('registrations', ['id' => $registration->id]);
        $this->assertDatabaseHas('payments', ['id' => $payment->id]);
        $this->assertDatabaseHas('tickets', ['id' => $ticket->id]);
        $this->assertDatabaseHas('attendances', ['id' => $attendance->id]);
    }

    public function test_soft_deleted_user_cannot_log_in(): void
    {
        $user = User::factory()->create([
            'email' => 'deactivated@example.test',
            'password' => 'password',
        ]);
        $user->delete();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'deactivated@example.test',
            'password' => 'password',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');

        $this->assertGuest();
    }

    public function test_user_with_registration_history_cannot_be_hard_deleted(): void
    {
        $user = User::factory()->create();
        $registration = Registration::factory()->confirmed()->create(['user_id' => $user->id]);

        try {
            $user->forceDelete();
            $this->fail('A user referenced by registration history must not be hard-deleted.');
        } catch (QueryException) {
            $this->assertDatabaseHas('users', ['id' => $user->id]);
            $this->assertDatabaseHas('registrations', ['id' => $registration->id]);
        }
    }
}
