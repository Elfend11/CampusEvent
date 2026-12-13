<?php

namespace App\Http\Resources;

use App\Models\OrganizationApplication;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin OrganizationApplication
 */
class OrganizationApplicationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'status' => $this->status,
            'description' => $this->description,
            'category' => $this->category,
            'representative_name' => $this->representative_name,
            'representative_position' => $this->representative_position,
            'representative_email' => $this->representative_email,
            'representative_phone' => $this->representative_phone,
            'institution' => $this->institution,
            'social_link' => $this->social_link,
            'decision_reason' => $this->decision_reason,
            'decided_at' => $this->decided_at?->toIso8601String(),
            'approved_organization_id' => $this->approved_organization_id,
            'possible_community_duplicate' => $this->when(
                $this->relationLoaded('identityKey'),
                fn () => $this->type === 'COMMUNITY'
                    && $this->identityKey?->approved_organization_id !== null,
            ),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
