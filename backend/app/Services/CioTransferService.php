<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\CioTransferHistory;
use App\Models\CioTransferRequest;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CioTransferService
{
    public function start(
        User $actor,
        Organization $organization,
        string $candidateEmail,
        ?string $reason = null,
    ): CioTransferRequest {
        return DB::transaction(function () use ($actor, $organization, $candidateEmail, $reason) {
            $lockedOrganization = Organization::query()
                ->whereKey($organization->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                ! $actor->hasRole(UserRole::SUPER_ADMIN)
                    && $lockedOrganization->cio_user_id === $actor->id,
                403,
                'Hanya CIO aktif organisasi ini yang dapat mengajukan transfer.',
            );

            $candidate = $this->candidateFromEmail($candidateEmail);
            $this->assertCandidateDiffersFromCurrentCio($candidate, $lockedOrganization);
            $this->assertNoActiveTransfer($lockedOrganization);

            $transfer = CioTransferRequest::query()->create([
                'organization_id' => $lockedOrganization->id,
                'old_cio_user_id' => $actor->id,
                'candidate_user_id' => $candidate->id,
                'requested_by_user_id' => $actor->id,
                'mode' => CioTransferRequest::MODE_STANDARD,
                'status' => CioTransferRequest::STATUS_PENDING_CANDIDATE,
                'candidate_status' => 'PENDING',
                'reason' => $reason,
                'active_organization_id' => $lockedOrganization->id,
            ]);

            $this->recordHistory(
                $transfer,
                $actor,
                'REQUESTED',
                null,
                $transfer->status,
                $reason,
            );

            return $transfer->load(['organization', 'oldCio', 'candidate', 'history.actor']);
        });
    }

    public function startRecovery(
        User $admin,
        Organization $organization,
        string $candidateEmail,
        string $recoveryReason,
        string $verificationNotes,
    ): CioTransferRequest {
        return DB::transaction(function () use (
            $admin,
            $organization,
            $candidateEmail,
            $recoveryReason,
            $verificationNotes,
        ) {
            $lockedOrganization = Organization::query()
                ->whereKey($organization->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $admin->hasRole(UserRole::SUPER_ADMIN),
                403,
                'Hanya Admin platform yang dapat memulai pemulihan CIO.',
            );

            abort_if(
                $lockedOrganization->cio_user_id === null,
                409,
                'Organisasi belum memiliki CIO terverifikasi; pemetaan legacy tidak dilakukan otomatis.',
            );

            $candidate = $this->candidateFromEmail($candidateEmail);
            $this->assertCandidateDiffersFromCurrentCio($candidate, $lockedOrganization);
            $this->assertNoActiveTransfer($lockedOrganization);

            $transfer = CioTransferRequest::query()->create([
                'organization_id' => $lockedOrganization->id,
                'old_cio_user_id' => $lockedOrganization->cio_user_id,
                'candidate_user_id' => $candidate->id,
                'requested_by_user_id' => $admin->id,
                'mode' => CioTransferRequest::MODE_RECOVERY,
                'status' => CioTransferRequest::STATUS_PENDING_CANDIDATE,
                'candidate_status' => 'PENDING',
                'recovery_reason' => $recoveryReason,
                'verification_notes' => $verificationNotes,
                'active_organization_id' => $lockedOrganization->id,
            ]);

            $this->recordHistory(
                $transfer,
                $admin,
                'RECOVERY_INITIATED',
                null,
                $transfer->status,
                "Alasan: {$recoveryReason}\nVerifikasi: {$verificationNotes}",
            );

            return $transfer->load(['organization', 'oldCio', 'candidate', 'history.actor']);
        });
    }

    public function respond(
        User $candidate,
        CioTransferRequest $transfer,
        bool $accept,
        ?string $reason = null,
    ): CioTransferRequest {
        return DB::transaction(function () use ($candidate, $transfer, $accept, $reason) {
            $organization = Organization::query()
                ->whereKey($transfer->organization_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedTransfer = CioTransferRequest::query()
                ->whereKey($transfer->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $lockedTransfer->candidate_user_id === $candidate->id
                    && ! $candidate->hasRole(UserRole::SUPER_ADMIN),
                403,
                'Hanya calon CIO yang ditunjuk yang dapat merespons.',
            );
            abort_unless(
                $lockedTransfer->status === CioTransferRequest::STATUS_PENDING_CANDIDATE,
                409,
                'Permintaan transfer ini sudah tidak menunggu respons calon CIO.',
            );
            abort_unless(
                $organization->cio_user_id === $lockedTransfer->old_cio_user_id,
                409,
                'CIO organisasi telah berubah; permintaan transfer ini tidak dapat dilanjutkan.',
            );

            $oldStatus = $lockedTransfer->status;
            $lockedTransfer->candidate_status = $accept ? 'ACCEPTED' : 'DECLINED';
            $lockedTransfer->candidate_response_reason = $accept ? null : $reason;
            $lockedTransfer->candidate_responded_at = now();
            $lockedTransfer->status = $accept
                ? CioTransferRequest::STATUS_PENDING_ADMIN
                : CioTransferRequest::STATUS_DECLINED;

            if (! $accept) {
                $lockedTransfer->active_organization_id = null;
            }

            $lockedTransfer->save();
            $this->recordHistory(
                $lockedTransfer,
                $candidate,
                $accept ? 'CANDIDATE_ACCEPTED' : 'CANDIDATE_DECLINED',
                $oldStatus,
                $lockedTransfer->status,
                $reason,
            );

            return $lockedTransfer->load(['organization', 'oldCio', 'candidate', 'history.actor']);
        });
    }

    public function decide(
        User $admin,
        CioTransferRequest $transfer,
        bool $approve,
        string $reason,
    ): CioTransferRequest {
        return DB::transaction(function () use ($admin, $transfer, $approve, $reason) {
            $organization = Organization::query()
                ->whereKey($transfer->organization_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedTransfer = CioTransferRequest::query()
                ->whereKey($transfer->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $admin->hasRole(UserRole::SUPER_ADMIN),
                403,
                'Hanya Admin platform yang dapat memutuskan transfer CIO.',
            );
            abort_unless(
                $lockedTransfer->status === CioTransferRequest::STATUS_PENDING_ADMIN
                    && $lockedTransfer->candidate_status === 'ACCEPTED',
                409,
                'Transfer hanya dapat diputuskan setelah calon CIO menerima.',
            );
            abort_unless(
                $organization->cio_user_id === $lockedTransfer->old_cio_user_id,
                409,
                'CIO organisasi telah berubah; transfer ini tidak dapat disetujui.',
            );

            if ($approve) {
                $candidate = User::query()
                    ->whereKey($lockedTransfer->candidate_user_id)
                    ->lockForUpdate()
                    ->first();

                abort_if(
                    $candidate === null || $candidate->hasRole(UserRole::SUPER_ADMIN),
                    409,
                    'Calon CIO tidak lagi memenuhi syarat untuk ditetapkan.',
                );

                $organization->cio_user_id = $candidate->id;
                $organization->save();
            }

            $oldStatus = $lockedTransfer->status;
            $lockedTransfer->status = $approve
                ? CioTransferRequest::STATUS_APPROVED
                : CioTransferRequest::STATUS_REJECTED;
            $lockedTransfer->active_organization_id = null;
            $lockedTransfer->decided_by_user_id = $admin->id;
            $lockedTransfer->decision_reason = $reason;
            $lockedTransfer->decided_at = now();
            $lockedTransfer->save();

            $this->recordHistory(
                $lockedTransfer,
                $admin,
                $approve ? 'ADMIN_APPROVED' : 'ADMIN_REJECTED',
                $oldStatus,
                $lockedTransfer->status,
                $reason,
            );

            return $lockedTransfer->load(['organization', 'oldCio', 'candidate', 'decidedBy', 'history.actor']);
        });
    }

    /**
     * @return Collection<int, CioTransferRequest>
     */
    public function mine(User $user): Collection
    {
        return CioTransferRequest::query()
            ->where(function ($query) use ($user) {
                $query->where('old_cio_user_id', $user->id)
                    ->orWhere('candidate_user_id', $user->id);
            })
            ->with(['organization:id,name,status', 'oldCio:id,name', 'candidate:id,name', 'history.actor:id,name'])
            ->latest('id')
            ->get();
    }

    /**
     * @return Collection<int, Organization>
     */
    public function recoveryOrganizations(): Collection
    {
        return Organization::query()
            ->whereNotNull('cio_user_id')
            ->with('cio:id,name')
            ->select(['id', 'name', 'status', 'cio_user_id'])
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, CioTransferRequest>
     */
    public function adminIndex(): Collection
    {
        return CioTransferRequest::query()
            ->with([
                'organization:id,name,status',
                'oldCio:id,name',
                'candidate:id,name',
                'requestedBy:id,name',
                'decidedBy:id,name',
                'history.actor:id,name',
            ])
            ->latest('id')
            ->limit(100)
            ->get();
    }

    private function candidateFromEmail(string $email): User
    {
        $candidate = User::query()->where('email', $email)->first();

        if ($candidate === null || $candidate->hasRole(UserRole::SUPER_ADMIN)) {
            throw ValidationException::withMessages([
                'candidate_email' => 'Akun calon CIO tidak tersedia untuk transfer.',
            ]);
        }

        return $candidate;
    }

    private function assertCandidateDiffersFromCurrentCio(
        User $candidate,
        Organization $organization,
    ): void {
        abort_if(
            $candidate->id === $organization->cio_user_id,
            422,
            'Calon CIO harus berbeda dari CIO saat ini.',
        );
    }

    private function assertNoActiveTransfer(Organization $organization): void
    {
        abort_if(
            CioTransferRequest::query()
                ->where('active_organization_id', $organization->id)
                ->exists(),
            409,
            'Organisasi sudah memiliki transfer CIO aktif.',
        );
    }

    private function recordHistory(
        CioTransferRequest $transfer,
        User $actor,
        string $action,
        ?string $fromStatus,
        string $toStatus,
        ?string $reason,
    ): void {
        CioTransferHistory::query()->create([
            'cio_transfer_request_id' => $transfer->id,
            'actor_id' => $actor->id,
            'action' => $action,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'reason' => $reason,
            'occurred_at' => now(),
        ]);
    }
}
