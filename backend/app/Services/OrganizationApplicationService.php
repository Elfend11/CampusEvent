<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\OrganizationApplication;
use App\Models\OrganizationIdentityKey;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class OrganizationApplicationService
{
    public function __construct(
        private readonly OrganizationIdentityNormalizer $normalizer,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function submit(array $data, User $applicant): OrganizationApplication
    {
        $normalizedName = $this->normalizer->normalize($data['name']);
        $normalizedInstitution = isset($data['institution'])
            ? $this->normalizer->normalize($data['institution'])
            : null;

        if (mb_strlen($normalizedName, 'UTF-8') > 255) {
            throw ValidationException::withMessages([
                'name' => 'Nama terlalu panjang setelah normalisasi identitas.',
            ]);
        }

        if ($normalizedInstitution !== null && mb_strlen($normalizedInstitution, 'UTF-8') > 255) {
            throw ValidationException::withMessages([
                'institution' => 'Asal institusi terlalu panjang setelah normalisasi identitas.',
            ]);
        }

        $identityKey = $this->normalizer->key(
            $data['type'],
            $normalizedName,
            $normalizedInstitution,
        );

        return DB::transaction(function () use (
            $data,
            $applicant,
            $normalizedName,
            $normalizedInstitution,
            $identityKey,
        ) {
            DB::table('organization_identity_keys')->insertOrIgnore([
                'identity_key' => $identityKey,
                'type' => $data['type'],
                'normalized_name' => $normalizedName,
                'normalized_institution' => $data['type'] === OrganizationApplication::TYPE_FORMAL
                    ? $normalizedInstitution
                    : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $identity = OrganizationIdentityKey::query()
                ->whereKey($identityKey)
                ->lockForUpdate()
                ->firstOrFail();

            $pendingApplication = OrganizationApplication::query()
                ->where('identity_key', $identityKey)
                ->where('status', OrganizationApplication::STATUS_PENDING)
                ->lockForUpdate()
                ->exists();

            if ($pendingApplication) {
                throw ValidationException::withMessages([
                    'name' => 'Pengajuan dengan identitas organisasi ini masih menunggu pemeriksaan.',
                ]);
            }

            if (
                $data['type'] === OrganizationApplication::TYPE_FORMAL
                && $identity->approved_organization_id !== null
            ) {
                throw ValidationException::withMessages([
                    'name' => 'Organisasi Formal dengan identitas ini sudah disetujui.',
                ]);
            }

            return OrganizationApplication::query()->create([
                ...$data,
                'applicant_user_id' => $applicant->id,
                'status' => OrganizationApplication::STATUS_PENDING,
                'normalized_name' => $normalizedName,
                'normalized_institution' => $normalizedInstitution,
                'identity_key' => $identityKey,
                'pending_identity_key' => $identityKey,
            ]);
        }, attempts: 3);
    }

    public function decide(
        OrganizationApplication $application,
        User $admin,
        string $decision,
        string $reason,
    ): OrganizationApplication {
        return DB::transaction(function () use ($application, $admin, $decision, $reason) {
            $identityKey = OrganizationApplication::query()
                ->whereKey($application->id)
                ->value('identity_key');

            if ($identityKey === null) {
                abort(404);
            }

            $identity = OrganizationIdentityKey::query()
                ->whereKey($identityKey)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedApplication = OrganizationApplication::query()
                ->whereKey($application->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedApplication->status !== OrganizationApplication::STATUS_PENDING) {
                throw new ConflictHttpException('Pengajuan ini sudah memiliki keputusan final.');
            }

            if ($lockedApplication->pending_identity_key !== $identity->identity_key) {
                throw new ConflictHttpException('Slot identitas pengajuan tidak lagi valid.');
            }

            $approvedOrganizationId = null;

            if ($decision === OrganizationApplication::STATUS_APPROVED) {
                if (
                    $lockedApplication->type === OrganizationApplication::TYPE_FORMAL
                    && $identity->approved_organization_id !== null
                ) {
                    throw new ConflictHttpException('Organisasi Formal dengan identitas ini sudah disetujui.');
                }

                $activeApplicant = DB::table('users')
                    ->where('id', $lockedApplication->applicant_user_id)
                    ->whereNull('deleted_at')
                    ->lockForUpdate()
                    ->first();

                if ($activeApplicant === null) {
                    throw new ConflictHttpException('Akun pemohon tidak aktif dan tidak dapat ditetapkan sebagai CIO.');
                }

                $organization = new Organization([
                    'name' => $lockedApplication->name,
                    'type' => $lockedApplication->type,
                    'status' => Organization::STATUS_ACTIVE,
                ]);
                $organization->cio_user_id = $lockedApplication->applicant_user_id;
                $organization->save();
                $approvedOrganizationId = $organization->id;
            }

            $lockedApplication->forceFill([
                'status' => $decision,
                'pending_identity_key' => null,
                'reviewed_by' => $admin->id,
                'approved_organization_id' => $approvedOrganizationId,
                'decision_reason' => $reason,
                'decided_at' => now(),
            ])->save();

            if (
                $decision === OrganizationApplication::STATUS_APPROVED
                && $identity->approved_organization_id === null
            ) {
                $identity->forceFill([
                    'approved_organization_id' => $approvedOrganizationId,
                ])->save();
            }

            return $lockedApplication->fresh(['identityKey']);
        }, attempts: 3);
    }
}
