<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Origin', 'http://localhost:8000');
    }

    public function test_password_change_revokes_api_tokens_and_other_database_sessions(): void
    {
        Config::set('session.driver', 'database');
        $user = User::factory()->create([
            'password' => 'CurrentPassword123!',
        ]);
        $token = $user->createToken('existing-device');
        $otherSessionId = 'other-session-id';

        DB::table('sessions')->insert([
            'id' => $otherSessionId,
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);

        $this->withToken($token->plainTextToken)
            ->putJson('/api/v1/profile', [
                'current_password' => 'CurrentPassword123!',
                'password' => 'NewPassword123!',
            ])
            ->assertOk();

        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $token->accessToken->id,
        ]);
        $this->assertDatabaseMissing('sessions', ['id' => $otherSessionId]);
        $this->assertTrue(Hash::check('NewPassword123!', $user->fresh()->password));

        Auth::forgetGuards();
        $this->withToken($token->plainTextToken)
            ->getJson('/api/v1/profile')
            ->assertUnauthorized();
    }

    public function test_profile_rejects_email_changes_until_verified_change_flow_exists(): void
    {
        $user = User::factory()->create([
            'email' => 'verified@example.test',
            'email_verified_at' => now(),
            'password' => 'CurrentPassword123!',
        ]);

        $this->actingAs($user)
            ->putJson('/api/v1/profile', [
                'current_password' => 'CurrentPassword123!',
                'email' => 'new@example.test',
            ])
            ->assertJsonValidationErrors('email');

        $this->assertSame('verified@example.test', $user->fresh()->email);
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertDatabaseMissing('email_verification_codes', ['user_id' => $user->id]);
    }

    public function test_profile_update_is_rate_limited(): void
    {
        $user = User::factory()->create();

        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->actingAs($user)
                ->putJson('/api/v1/profile', ['name' => "Updated Name {$attempt}"])
                ->assertOk();
        }

        $this->actingAs($user)
            ->putJson('/api/v1/profile', ['name' => 'Rate limit exceeded'])
            ->assertStatus(429);
    }
}
