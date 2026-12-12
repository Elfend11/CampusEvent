<?php

namespace App\Http\Resources;

use App\Models\Organization;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Organization
 */
class OrganizationResource extends JsonResource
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
            'cio' => $this->whenLoaded('cio', fn () => $this->cio ? [
                'id' => $this->cio->id,
                'name' => $this->cio->name,
            ] : null),
            'members_count' => $this->whenCounted('members'),
            'members' => $this->whenLoaded(
                'members',
                fn () => OrganizationMemberResource::collection($this->members),
            ),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
