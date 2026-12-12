<?php

namespace Tests\Feature\Organization;

use App\Enums\UserRole;
use App\Models\Organization;
use App\Models\OrganizationApplication;
use App\Models\User;
use App\Models\UserRoleAssignment;
use App\Services\OrganizationIdentityNormalizer;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class OrganizationApplicationTest extends TestCase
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

    /**
     * @return array<string, mixed>
     */
    private function applicationPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Komunitas Sains Kampus',
            'type' => 'COMMUNITY',
            'description' => 'Komunitas untuk kegiatan sains kampus.',
            'category' => 'Sains',
            'representative_name' => 'Perwakilan Organisasi',
            'representative_position' => 'Koordinator',
            'representative_email' => 'contact@example.test',
            'representative_phone' => null,
            'institution' => null,
            'social_link' => 'https://example.test/community',
        ], $overrides);
    }

    public function test_student_can_submit_formal_and_community_applications_without_becoming_cio(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);

        $this->actingAs($student)
            ->postJson('/api/v1/organization-applications', $this->applicationPayload([
                'name' => 'Himpunan Teknologi',
                'type' => 'FORMAL',
                'institution' => 'Universitas Contoh',
            ]))
            ->assertCreated()
            ->assertJsonPath('data.status', OrganizationApplication::STATUS_PENDING)
            ->assertJsonPath('data.type', OrganizationApplication::TYPE_FORMAL);

        $this->actingAs($student)
            ->postJson('/api/v1/organization-applications', $this->applicationPayload([
                'name' => 'Komunitas Desain',
            ]))
            ->assertCreated()
            ->assertJsonPath('data.status', OrganizationApplication::STATUS_PENDING);

        $this->assertDatabaseCount('organization_applications', 2);
        $this->assertDatabaseCount('organizations', 0);
        $this->assertDatabaseHas('user_roles', [
            'user_id' => $student->id,
            'role' => UserRole::STUDENT->value,
        ]);
        $this->assertDatabaseMissing('user_roles', [
            'user_id' => $student->id,
            'role' => UserRole::ORGANIZATION_ADMIN->value,
        ]);
    }

    public function test_formal_applications_require_an_institution_and_one_contact_method(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);

        $this->actingAs($student)
            ->postJson('/api/v1/organization-applications', $this->applicationPayload([
                'type' => 'FORMAL',
                'institution' => null,
                'representative_email' => null,
                'representative_phone' => null,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['institution', 'representative_email', 'representative_phone']);

        $this->assertDatabaseCount('organization_applications', 0);
    }

    public function test_pending_identity_is_unique_but_one_user_can_apply_for_different_organizations(): void
    {
        $firstStudent = $this->userWithRole(UserRole::STUDENT);
        $secondStudent = $this->userWithRole(UserRole::STUDENT);
        $this->actingAs($firstStudent)
            ->postJson('/api/v1/organization-applications', $this->applicationPayload([
                'type' => 'FORMAL',
                'institution' => 'Universitas Contoh',
            ]))
            ->assertCreated();

        $this->actingAs($secondStudent)
            ->postJson('/api/v1/organization-applications', $this->applicationPayload([
                'name' => ' komunitas   sains kampus ',
                'type' => 'FORMAL',
                'institution' => ' universitas contoh ',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->actingAs($firstStudent)
            ->postJson('/api/v1/organization-applications', $this->applicationPayload([
                'name' => 'Komunitas Seni Kampus',
            ]))
            ->assertCreated();

        $this->assertDatabaseCount('organization_applications', 2);
    }

    public function test_identity_normalization_uses_nfkc_case_folding_and_collapsed_whitespace(): void
    {
        $firstStudent = $this->userWithRole(UserRole::STUDENT);
        $secondStudent = $this->userWithRole(UserRole::STUDENT);

        $this->actingAs($firstStudent)
            ->postJson('/api/v1/organization-applications', $this->applicationPayload([
                'name' => '  Ｓｔｒａｓｓｅ　　Ｃｌｕｂ ',
                'type' => 'FORMAL',
                'institution' => ' UNIVERSITAS   CONTOH ',
            ]))
            ->assertCreated();

        $this->actingAs($secondStudent)
            ->postJson('/api/v1/organization-applications', $this->applicationPayload([
                'name' => 'strasse club',
                'type' => 'FORMAL',
                'institution' => 'universitas contoh',
            ]))
            ->assertUnprocessable();

        $this->assertDatabaseCount('organization_applications', 1);
    }

    public function test_normalized_identity_expansion_cannot_overflow_persisted_columns(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);

        $this->actingAs($student)
            ->postJson('/api/v1/organization-applications', $this->applicationPayload([
                'name' => str_repeat('ﬃ', 255),
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->assertDatabaseCount('organization_applications', 0);
    }

    public function test_users_only_see_their_own_applications_and_non_students_cannot_submit(): void
    {
        $owner = $this->userWithRole(UserRole::STUDENT);
        $other = $this->userWithRole(UserRole::STUDENT);
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);

        $created = $this->actingAs($owner)
            ->postJson('/api/v1/organization-applications', $this->applicationPayload())
            ->assertCreated();
        $applicationId = $created->json('data.id');

        $this->actingAs($other)
            ->getJson('/api/v1/organization-applications/mine')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->actingAs($admin)
            ->postJson('/api/v1/organization-applications', $this->applicationPayload([
                'name' => 'Admin Tidak Mengajukan',
            ]))
            ->assertForbidden();

        $this->actingAs($owner)
            ->postJson("/api/v1/admin/organization-applications/{$applicationId}/approve", ['reason' => 'Tidak berwenang.'])
            ->assertForbidden();

        $this->assertDatabaseCount('organizations', 0);
    }

    public function test_admin_review_exposes_only_application_metadata_and_can_open_details(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);

        $created = $this->actingAs($student)
            ->postJson('/api/v1/organization-applications', $this->applicationPayload())
            ->assertCreated();
        $applicationId = $created->json('data.id');

        $queue = $this->actingAs($admin)
            ->getJson('/api/v1/admin/organization-applications')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->assertArrayNotHasKey('representative_email', $queue->json('data.0'));
        $this->assertArrayNotHasKey('applicant_user_id', $queue->json('data.0'));

        $this->actingAs($admin)
            ->getJson("/api/v1/admin/organization-applications/{$applicationId}")
            ->assertOk()
            ->assertJsonPath('data.representative_email', 'contact@example.test')
            ->assertJsonPath('data.status', OrganizationApplication::STATUS_PENDING);
    }

    public function test_admin_approval_atomically_creates_active_organization_and_assigns_first_cio(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);
        $created = $this->actingAs($student)
            ->postJson('/api/v1/organization-applications', $this->applicationPayload())
            ->assertCreated();
        $applicationId = $created->json('data.id');

        $approved = $this->actingAs($admin)
            ->postJson("/api/v1/admin/organization-applications/{$applicationId}/approve", [
                'reason' => 'Kewenangan perwakilan telah diverifikasi.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', OrganizationApplication::STATUS_APPROVED);
        $organizationId = $approved->json('data.approved_organization_id');
        $this->assertIsInt($organizationId);

        $this->assertDatabaseHas('organizations', [
            'id' => $organizationId,
            'name' => 'Komunitas Sains Kampus',
            'type' => 'COMMUNITY',
            'status' => Organization::STATUS_ACTIVE,
            'cio_user_id' => $student->id,
        ]);
        $this->assertDatabaseHas('organization_applications', [
            'id' => $applicationId,
            'reviewed_by' => $admin->id,
            'status' => OrganizationApplication::STATUS_APPROVED,
            'pending_identity_key' => null,
            'decision_reason' => 'Kewenangan perwakilan telah diverifikasi.',
        ]);
        $application = OrganizationApplication::query()->findOrFail($applicationId);
        $this->assertDatabaseHas('organization_identity_keys', [
            'identity_key' => $application->identity_key,
            'approved_organization_id' => $organizationId,
        ]);
        $this->assertDatabaseHas('user_roles', [
            'user_id' => $student->id,
            'role' => UserRole::STUDENT->value,
        ]);
        $this->assertDatabaseMissing('user_roles', [
            'user_id' => $student->id,
            'role' => UserRole::ORGANIZATION_ADMIN->value,
        ]);
    }

    public function test_admin_rejection_requires_a_reason_and_preserves_history_for_resubmission(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);
        $created = $this->actingAs($student)
            ->postJson('/api/v1/organization-applications', $this->applicationPayload())
            ->assertCreated();
        $applicationId = $created->json('data.id');

        $this->actingAs($admin)
            ->postJson("/api/v1/admin/organization-applications/{$applicationId}/reject", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');

        $this->actingAs($admin)
            ->postJson("/api/v1/admin/organization-applications/{$applicationId}/reject", [
                'reason' => 'Informasi perwakilan perlu dilengkapi.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', OrganizationApplication::STATUS_REJECTED);

        $this->actingAs($student)
            ->getJson('/api/v1/organization-applications/mine')
            ->assertOk()
            ->assertJsonPath('data.0.decision_reason', 'Informasi perwakilan perlu dilengkapi.');

        $this->actingAs($student)
            ->postJson('/api/v1/organization-applications', $this->applicationPayload())
            ->assertCreated();

        $this->assertDatabaseCount('organization_applications', 2);
        $this->assertDatabaseHas('organization_applications', [
            'id' => $applicationId,
            'status' => OrganizationApplication::STATUS_REJECTED,
            'pending_identity_key' => null,
        ]);
        $this->assertDatabaseHas('organization_applications', [
            'applicant_user_id' => $student->id,
            'identity_key' => OrganizationApplication::query()->whereKey($applicationId)->value('identity_key'),
            'status' => OrganizationApplication::STATUS_PENDING,
        ]);
    }

    public function test_terminal_application_cannot_be_decided_again(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);
        $created = $this->actingAs($student)
            ->postJson('/api/v1/organization-applications', $this->applicationPayload())
            ->assertCreated();
        $applicationId = $created->json('data.id');

        $this->actingAs($admin)
            ->postJson("/api/v1/admin/organization-applications/{$applicationId}/reject", [
                'reason' => 'Tidak memenuhi persyaratan.',
            ])
            ->assertOk();

        $this->actingAs($admin)
            ->postJson("/api/v1/admin/organization-applications/{$applicationId}/approve", [
                'reason' => 'Keputusan kedua tidak boleh berlaku.',
            ])
            ->assertStatus(409);

        $this->assertDatabaseCount('organizations', 0);
        $this->assertDatabaseCount('organization_applications', 1);
    }

    public function test_same_named_community_after_approval_remains_a_manual_candidate_not_a_permanent_block(): void
    {
        $firstStudent = $this->userWithRole(UserRole::STUDENT);
        $secondStudent = $this->userWithRole(UserRole::STUDENT);
        $admin = $this->userWithRole(UserRole::SUPER_ADMIN);

        $created = $this->actingAs($firstStudent)
            ->postJson('/api/v1/organization-applications', $this->applicationPayload())
            ->assertCreated();
        $applicationId = $created->json('data.id');
        $this->actingAs($admin)
            ->postJson("/api/v1/admin/organization-applications/{$applicationId}/approve", [
                'reason' => 'Pengajuan pertama disetujui.',
            ])
            ->assertOk();

        $this->actingAs($secondStudent)
            ->postJson('/api/v1/organization-applications', $this->applicationPayload())
            ->assertCreated()
            ->assertJsonPath('data.possible_community_duplicate', true)
            ->assertJsonPath('data.status', OrganizationApplication::STATUS_PENDING);

        $secondApplicationId = OrganizationApplication::query()
            ->where('applicant_user_id', $secondStudent->id)
            ->value('id');
        $this->actingAs($admin)
            ->getJson("/api/v1/admin/organization-applications/{$secondApplicationId}")
            ->assertOk()
            ->assertJsonPath('data.possible_community_duplicate', true);

        $this->assertDatabaseCount('organizations', 1);
        $this->assertDatabaseCount('organization_applications', 2);
    }

    public function test_mysql_enforced_check_and_unique_index_protect_pending_identity_state(): void
    {
        $student = $this->userWithRole(UserRole::STUDENT);
        $secondStudent = $this->userWithRole(UserRole::STUDENT);
        $this->actingAs($student)
            ->postJson('/api/v1/organization-applications', $this->applicationPayload())
            ->assertCreated();

        $application = OrganizationApplication::query()->firstOrFail();

        try {
            DB::table('organization_applications')
                ->where('id', $application->id)
                ->update(['pending_identity_key' => null]);
            $this->fail('The identity CHECK must reject a pending application without its key.');
        } catch (QueryException) {
            $this->assertDatabaseHas('organization_applications', [
                'id' => $application->id,
                'pending_identity_key' => $application->identity_key,
            ]);
        }

        try {
            DB::table('organization_applications')->insert([
                'applicant_user_id' => $secondStudent->id,
                'name' => 'Nama Duplikat',
                'type' => 'COMMUNITY',
                'status' => 'PENDING',
                'description' => 'Data uji.',
                'category' => 'Uji',
                'representative_name' => 'Perwakilan',
                'representative_position' => 'Koordinator',
                'representative_email' => 'second@example.test',
                'normalized_name' => $application->normalized_name,
                'identity_key' => $application->identity_key,
                'pending_identity_key' => $application->identity_key,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('The unique pending key must reject duplicate pending applications.');
        } catch (QueryException) {
            $this->assertDatabaseCount('organization_applications', 1);
        }
    }

    public function test_parallel_first_submissions_serialize_on_the_identity_registry(): void
    {
        $firstStudent = $this->userWithRole(UserRole::STUDENT);
        $secondStudent = $this->userWithRole(UserRole::STUDENT);
        $payload = $this->applicationPayload([
            'name' => 'Komunitas Paralel',
        ]);
        $normalizer = app(OrganizationIdentityNormalizer::class);
        $normalizedName = $normalizer->normalize($payload['name']);
        $identityKey = $normalizer->key('COMMUNITY', $normalizedName, null);
        $barrierPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'campusevent-application-'.bin2hex(random_bytes(8));

        DB::commit();

        try {
            $worker = <<<'PHP'
                require 'vendor/autoload.php';
                $app = require 'bootstrap/app.php';
                $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
                $barrier = $argv[3];
                $deadline = microtime(true) + 10;
                while (! is_file($barrier) && microtime(true) < $deadline) {
                    usleep(10000);
                }
                if (! is_file($barrier)) {
                    fwrite(STDERR, 'Concurrency barrier timed out.');
                    exit(2);
                }
                $data = json_decode($argv[2], true, 512, JSON_THROW_ON_ERROR);
                $user = App\Models\User::query()->findOrFail((int) $argv[1]);
                try {
                    app(App\Services\OrganizationApplicationService::class)->submit($data, $user);
                    echo 'created';
                } catch (Illuminate\Validation\ValidationException) {
                    echo 'duplicate';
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
                (string) $firstStudent->id,
                json_encode($payload, JSON_THROW_ON_ERROR),
                $barrierPath,
            ], base_path(), $environment);
            $second = new Process([
                PHP_BINARY,
                '-r',
                $worker,
                '--',
                (string) $secondStudent->id,
                json_encode($payload, JSON_THROW_ON_ERROR),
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
                ['created', 'duplicate'],
                [trim($first->getOutput()), trim($second->getOutput())],
            );
            $this->assertSame(
                1,
                DB::table('organization_applications')->where('identity_key', $identityKey)->count(),
            );
        } finally {
            if (is_file($barrierPath)) {
                unlink($barrierPath);
            }

            DB::table('organization_applications')->where('identity_key', $identityKey)->delete();
            DB::table('organization_identity_keys')->where('identity_key', $identityKey)->delete();
            DB::table('user_roles')
                ->whereIn('user_id', [$firstStudent->id, $secondStudent->id])
                ->delete();
            DB::table('users')->whereIn('id', [$firstStudent->id, $secondStudent->id])->delete();
        }
    }
}
