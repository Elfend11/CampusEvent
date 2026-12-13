<?php

namespace App\Http\Resources;

use App\Enums\UserRole;
use App\Models\CioTransferRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CioTransferRequest
 */
class CioTransferResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isPlatformAdmin = $request->user()?->loadMissing('roles')
            ->roles
            ->contains(fn ($role) => $role->role === UserRole::SUPER_ADMIN) ?? false;

        return [
            'id' => $this->id,
            'organization' => $this->whenLoaded('organization', fn () => [
                'id' => $this->organization->id,
                'name' => $this->organization->name,
                'status' => $this->organization->status,
            ]),
            'old_cio' => $this->whenLoaded('oldCio', fn () => [
                'id' => $this->oldCio->id,
                'name' => $this->oldCio->name,
            ]),
            'candidate' => $this->whenLoaded('candidate', fn () => [
                'id' => $this->candidate->id,
                'name' => $this->candidate->name,
            ]),
            'mode' => $this->mode,
            'status' => $this->status,
            'candidate_status' => $this->candidate_status,
            'reason' => $this->reason,
            'recovery_reason' => $this->when($isPlatformAdmin, $this->recovery_reason),
            'verification_notes' => $this->when($isPlatformAdmin, $this->verification_notes),
            'candidate_response_reason' => $this->candidate_response_reason,
            'candidate_responded_at' => $this->candidate_responded_at?->toIso8601String(),
            'requested_by' => $this->whenLoaded('requestedBy', fn () => [
                'id' => $this->requestedBy->id,
                'name' => $this->requestedBy->name,
            ]),
            'decided_by' => $this->whenLoaded('decidedBy', fn () => [
                'id' => $this->decidedBy->id,
                'name' => $this->decidedBy->name,
            ]),
            'decision_reason' => $this->decision_reason,
            'decided_at' => $this->decided_at?->toIso8601String(),
            'history' => CioTransferHistoryResource::collection($this->whenLoaded('history')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
