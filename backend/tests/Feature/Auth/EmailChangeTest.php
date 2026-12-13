<?php

namespace Tests\Feature\Auth;

use App\Mail\EmailChangedNotification;
use App\Mail\EmailChangeVerificationCode;
use App\Models\EmailChangeCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailChangeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Origin', 'http://localhost:8000');
        Config::set('session.driver', 'database');
    }

    public function test_email_change_keeps_old_address_until_otp_and_then_revokes_access(): void
    {
        Mail::fake();
        Config::set('session.driver', 'database');

        $user = User::factory()->create([
            'email' => 'current@example.test',
            'email_verified_at' => now(),
            'password' => 'CurrentPassword123!',
        ]);
        $token = $user->createToken('existing-device');
        $otherSessionId = 'email-change-other-session';

        DB::table('sessions')->insert([
            'id' => $otherSessionId,
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($user)
            ->postJson('/api/v1/profile/email-change', [
                'new_email' => 'new@example.test',
                'current_password' => 'CurrentPassword123!',
            ])
            ->assertOk()
            ->assertJsonPath('data.pending_email', 'new@example.test')
            ->assertJsonMissingPath('data.code');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'current@example.test',
            'pending_email' => 'new@example.test',
        ]);

        $code = $this->sentCodeTo('new@example.test');
        $this->assertTrue(Hash::check(
            $code,
            EmailChangeCode::query()->where('user_id', $user->id)->value('code_hash'),
        ));

        $this->actingAs($user)
            ->postJson('/api/v1/profile/email-change/verify', ['code' => $code])
            ->assertOk()
            ->assertJsonPath('data.requires_login', true)
            ->assertJsonPath('data.notification_sent', true);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'new@example.test',
            'pending_email' => null,
        ]);
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertDatabaseMissing('email_change_codes', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $token->accessToken->id]);
        $this->assertDatabaseMissing('sessions', ['id' => $otherSessionId]);
        $this->assertTrue(Auth::guard('web')->guest());

        Mail::assertSent(EmailChangedNotification::class, fn ($mail) => $mail->hasTo('current@example.test'));
    }

    public function test_invalid_or_expired_codes_never_replace_the_existing_email(): void
    {
        Mail::fake();
        $user = User::factory()->create([
            'email' => 'current@example.test',
            'email_verified_at' => now(),
            'password' => 'CurrentPassword123!',
        ]);

        $this->actingAs($user)
            ->postJson('/api/v1/profile/email-change', [
                'new_email' => 'new@example.test',
                'current_password' => 'CurrentPassword123!',
            ])
            ->assertOk();

        $code = $this->sentCodeTo('new@example.test');
        $wrongCode = str_pad((string) (((int) $code + 1) % 1_000_000), 6, '0', STR_PAD_LEFT);

        $this->actingAs($user)
            ->postJson('/api/v1/profile/email-change/verify', ['code' => $wrongCode])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'EMAIL_CHANGE_INVALID');

        $this->assertSame('current@example.test', $user->fresh()->email);
        $this->assertSame('new@example.test', $user->fresh()->pending_email);

        $this->travel(11)->minutes();

        $this->actingAs($user)
            ->postJson('/api/v1/profile/email-change/verify', ['code' => $code])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'EMAIL_CHANGE_EXPIRED');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'current@example.test',
            'pending_email' => null,
        ]);
    }

    public function test_too_many_wrong_codes_do_not_change_email_and_release_neither_identity(): void
    {
        Mail::fake();
        $user = User::factory()->create([
            'email' => 'current@example.test',
            'email_verified_at' => now(),
            'password' => 'CurrentPassword123!',
        ]);

        $this->actingAs($user)
            ->postJson('/api/v1/profile/email-change', [
                'new_email' => 'new@example.test',
                'current_password' => 'CurrentPassword123!',
            ])
            ->assertOk();

        $code = $this->sentCodeTo('new@example.test');
        $wrongCode = str_pad((string) (((int) $code + 1) % 1_000_000), 6, '0', STR_PAD_LEFT);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $response = $this->actingAs($user)
                ->postJson('/api/v1/profile/email-change/verify', ['code' => $wrongCode])
                ->assertUnprocessable();
        }

        $response->assertJsonPath('code', 'EMAIL_CHANGE_TOO_MANY_ATTEMPTS');
        $this->assertSame('current@example.test', $user->fresh()->email);
        $this->assertSame('new@example.test', $user->fresh()->pending_email);

        $this->actingAs($user)
            ->postJson('/api/v1/profile/email-change/verify', ['code' => $code])
            ->assertJsonPath('code', 'EMAIL_CHANGE_TOO_MANY_ATTEMPTS');
    }

    public function test_password_and_email_reservations_are_required(): void
    {
        Mail::fake();
        $firstUser = User::factory()->create([
            'email' => 'first@example.test',
            'email_verified_at' => now(),
            'password' => 'CurrentPassword123!',
        ]);
        $secondUser = User::factory()->create([
            'email' => 'second@example.test',
            'email_verified_at' => now(),
            'password' => 'CurrentPassword123!',
        ]);
        User::factory()->create(['email' => 'taken@example.test']);

        $this->actingAs($firstUser)
            ->postJson('/api/v1/profile/email-change', [
                'new_email' => 'reserved@example.test',
                'current_password' => 'WrongPassword123!',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');

        $this->actingAs($firstUser)
            ->postJson('/api/v1/profile/email-change', [
                'new_email' => 'taken@example.test',
                'current_password' => 'CurrentPassword123!',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('new_email');

        $this->actingAs($firstUser)
            ->postJson('/api/v1/profile/email-change', [
                'new_email' => 'reserved@example.test',
                'current_password' => 'CurrentPassword123!',
            ])
            ->assertOk();

        $this->actingAs($secondUser)
            ->postJson('/api/v1/profile/email-change', [
                'new_email' => 'reserved@example.test',
                'current_password' => 'CurrentPassword123!',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('new_email');

        $this->assertSame('first@example.test', $firstUser->fresh()->email);
        $this->assertSame('second@example.test', $secondUser->fresh()->email);
        $this->assertNull($secondUser->fresh()->pending_email);
    }

    public function test_email_change_resend_respects_database_cooldown(): void
    {
        Mail::fake();
        $user = User::factory()->create([
            'email' => 'current@example.test',
            'email_verified_at' => now(),
            'password' => 'CurrentPassword123!',
        ]);

        $this->actingAs($user)
            ->postJson('/api/v1/profile/email-change', [
                'new_email' => 'new@example.test',
                'current_password' => 'CurrentPassword123!',
            ])
            ->assertOk();

        $this->actingAs($user)
            ->postJson('/api/v1/profile/email-change/resend')
            ->assertStatus(429)
            ->assertJsonPath('code', 'EMAIL_CHANGE_RESEND_COOLDOWN');

        $this->travel(61)->seconds();

        $this->actingAs($user)
            ->postJson('/api/v1/profile/email-change/resend')
            ->assertOk()
            ->assertJsonPath('data.pending_email', 'new@example.test');

        Mail::assertSent(EmailChangeVerificationCode::class, 2);
    }

    public function test_email_change_verification_endpoint_is_rate_limited(): void
    {
        $user = User::factory()->create([
            'email' => 'current@example.test',
            'email_verified_at' => now(),
        ]);

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->actingAs($user)
                ->postJson('/api/v1/profile/email-change/verify', ['code' => '000000'])
                ->assertUnprocessable();
        }

        $this->actingAs($user)
            ->postJson('/api/v1/profile/email-change/verify', ['code' => '000000'])
            ->assertTooManyRequests();
    }

    public function test_expired_pending_email_reservation_can_be_reclaimed(): void
    {
        Mail::fake();
        $owner = User::factory()->create([
            'email' => 'owner@example.test',
            'email_verified_at' => now(),
            'password' => 'CurrentPassword123!',
        ]);
        $requester = User::factory()->create([
            'email' => 'requester@example.test',
            'email_verified_at' => now(),
            'password' => 'CurrentPassword123!',
        ]);

        $this->actingAs($owner)
            ->postJson('/api/v1/profile/email-change', [
                'new_email' => 'reserved@example.test',
                'current_password' => 'CurrentPassword123!',
            ])
            ->assertOk();

        $this->travel(11)->minutes();

        $this->actingAs($requester)
            ->postJson('/api/v1/profile/email-change', [
                'new_email' => 'reserved@example.test',
                'current_password' => 'CurrentPassword123!',
            ])
            ->assertOk();

        $this->assertNull($owner->fresh()->pending_email);
        $this->assertSame('reserved@example.test', $requester->fresh()->pending_email);
        $this->assertDatabaseMissing('email_change_codes', ['user_id' => $owner->id]);
    }

    public function test_email_change_fails_closed_when_all_session_revocation_is_unavailable(): void
    {
        Mail::fake();
        $user = User::factory()->create([
            'email' => 'current@example.test',
            'email_verified_at' => now(),
            'password' => 'CurrentPassword123!',
        ]);

        Config::set('session.driver', 'file');

        $this->actingAs($user)
            ->postJson('/api/v1/profile/email-change', [
                'new_email' => 'new@example.test',
                'current_password' => 'CurrentPassword123!',
            ])
            ->assertStatus(503)
            ->assertJsonPath('code', 'EMAIL_CHANGE_SESSION_REVOCATION_UNAVAILABLE');

        $this->assertSame('current@example.test', $user->fresh()->email);
        $this->assertNull($user->fresh()->pending_email);
        Mail::assertNothingSent();
    }

    public function test_verification_fails_closed_if_session_storage_changes_after_requesting_a_code(): void
    {
        Mail::fake();
        $user = User::factory()->create([
            'email' => 'current@example.test',
            'email_verified_at' => now(),
            'password' => 'CurrentPassword123!',
        ]);

        $this->actingAs($user)
            ->postJson('/api/v1/profile/email-change', [
                'new_email' => 'new@example.test',
                'current_password' => 'CurrentPassword123!',
            ])
            ->assertOk();

        $code = $this->sentCodeTo('new@example.test');
        Config::set('session.driver', 'file');

        $this->actingAs($user)
            ->postJson('/api/v1/profile/email-change/verify', ['code' => $code])
            ->assertStatus(503)
            ->assertJsonPath('code', 'EMAIL_CHANGE_SESSION_REVOCATION_UNAVAILABLE');

        $this->assertSame('current@example.test', $user->fresh()->email);
        $this->assertSame('new@example.test', $user->fresh()->pending_email);
    }

    private function sentCodeTo(string $email): string
    {
        $code = null;

        Mail::assertSent(
            EmailChangeVerificationCode::class,
            function (EmailChangeVerificationCode $mail) use ($email, &$code): bool {
                if (! $mail->hasTo($email)) {
                    return false;
                }

                $code = $mail->code;

                return true;
            },
        );

        if ($code === null) {
            throw new \RuntimeException('Expected an email change verification code.');
        }

        return $code;
    }
}
