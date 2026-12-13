<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\DemoAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoAccountsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_accounts_and_organization_are_idempotent(): void
    {
        $this->seed(DemoAccountsSeeder::class);
        $this->seed(DemoAccountsSeeder::class);

        $admin = User::where('email', 'admin@campusevent.test')->firstOrFail();
        $user = User::where('email', 'user@campusevent.test')->firstOrFail();
        $cio = User::where('email', 'cio@campusevent.test')->firstOrFail();
        $staff = User::where('email', 'staff@campusevent.test')->firstOrFail();
        $student = User::where('email', 'student01@campusevent.test')->firstOrFail();

        $this->assertTrue(Hash::check('Admin123!', $admin->password));
        $this->assertTrue(Hash::check('User123!', $user->password));
        $this->assertTrue(Hash::check('Cio123!', $cio->password));
        $this->assertTrue(Hash::check('Staff123!', $staff->password));
        $this->assertTrue(Hash::check('Student123!', $student->password));
        $this->assertTrue($admin->email_verified_at !== null);
        $this->assertTrue($user->email_verified_at !== null);
        $this->assertTrue($cio->email_verified_at !== null);
        $this->assertTrue($staff->email_verified_at !== null);
        $this->assertTrue($student->email_verified_at !== null);

        $this->assertTrue($admin->hasRole(UserRole::SUPER_ADMIN));
        $this->assertTrue($user->hasRole(UserRole::STUDENT));
        $this->assertFalse($user->hasRole(UserRole::SUPER_ADMIN));
        $this->assertFalse($user->hasRole(UserRole::CHECK_IN_OFFICER));
        $this->assertTrue($cio->hasRole(UserRole::STUDENT));
        $this->assertFalse($cio->hasRole(UserRole::SUPER_ADMIN));
        $this->assertTrue($staff->hasRole(UserRole::STUDENT));
        $this->assertTrue($student->hasRole(UserRole::STUDENT));

        $organization = Organization::where('name', 'CampusEvent Demo Organization')->firstOrFail();
        $this->assertSame('Community', $organization->type);
        $this->assertSame(Organization::STATUS_ACTIVE, $organization->status);
        $this->assertSame($cio->id, $organization->cio_user_id);

        $this->assertSame(1, User::where('email', 'admin@campusevent.test')->count());
        $this->assertSame(1, User::where('email', 'user@campusevent.test')->count());
        $this->assertSame(1, User::where('email', 'cio@campusevent.test')->count());
        $this->assertSame(1, User::where('email', 'staff@campusevent.test')->count());
        $this->assertSame(1, User::where('email', 'student01@campusevent.test')->count());
        $this->assertSame(1, Organization::where('name', 'CampusEvent Demo Organization')->count());
    }

    public function test_demo_accounts_can_login_and_receive_contexts(): void
    {
        $this->seed(DemoAccountsSeeder::class);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@campusevent.test',
            'password' => 'Admin123!',
        ])
            ->assertOk()
            ->assertJsonPath('data.roles.0', UserRole::SUPER_ADMIN->value);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'user@campusevent.test',
            'password' => 'User123!',
        ])
            ->assertOk()
            ->assertJsonPath('data.roles.0', UserRole::STUDENT->value)
            ->assertJsonPath('data.cio_organizations', []);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'cio@campusevent.test',
            'password' => 'Cio123!',
        ])
            ->assertOk()
            ->assertJsonPath('data.roles.0', UserRole::STUDENT->value)
            ->assertJsonPath('data.cio_organizations.0.name', 'CampusEvent Demo Organization');
    }

    public function test_demo_contexts_retain_backend_authorization_boundaries(): void
    {
        $this->seed(DemoAccountsSeeder::class);

        $admin = User::where('email', 'admin@campusevent.test')->firstOrFail();
        $user = User::where('email', 'user@campusevent.test')->firstOrFail();
        $cio = User::where('email', 'cio@campusevent.test')->firstOrFail();
        $organization = Organization::where('name', 'CampusEvent Demo Organization')->firstOrFail();

        $this->actingAs($user)
            ->getJson('/api/v1/admin/organization-applications')
            ->assertForbidden();

        $this->actingAs($user)
            ->putJson("/api/v1/organizations/{$organization->id}", [
                'name' => 'Unauthorized Change',
                'type' => 'Community',
            ])
            ->assertForbidden();

        $this->actingAs($cio)
            ->putJson("/api/v1/organizations/{$organization->id}", [
                'name' => 'CampusEvent Demo Organization',
                'type' => 'Community',
            ])
            ->assertOk();

        $this->actingAs($admin)
            ->getJson("/api/v1/organizations/{$organization->id}")
            ->assertOk();

        $this->actingAs($admin)
            ->getJson('/api/v1/reports/events/999999')
            ->assertNotFound();
    }

    public function test_demo_accounts_are_skipped_outside_local_and_testing(): void
    {
        $this->app['env'] = 'production';

        app(DemoAccountsSeeder::class)->run();

        $this->assertDatabaseMissing('users', ['email' => 'admin@campusevent.test']);
        $this->assertDatabaseMissing('users', ['email' => 'user@campusevent.test']);
        $this->assertDatabaseMissing('users', ['email' => 'cio@campusevent.test']);
        $this->assertDatabaseMissing('users', ['email' => 'staff@campusevent.test']);
        $this->assertDatabaseMissing('users', ['email' => 'student01@campusevent.test']);
    }

    public function test_demo_accounts_skip_the_operational_database_even_in_local_environment(): void
    {
        $originalDatabase = config('database.connections.mysql.database');
        $this->app['env'] = 'local';
        config(['database.connections.mysql.database' => 'campusevent']);

        try {
            app(DemoAccountsSeeder::class)->run();
        } finally {
            config(['database.connections.mysql.database' => $originalDatabase]);
            $this->app['env'] = 'testing';
        }

        $this->assertDatabaseMissing('users', ['email' => 'admin@campusevent.test']);
        $this->assertDatabaseMissing('users', ['email' => 'staff@campusevent.test']);
    }
}
