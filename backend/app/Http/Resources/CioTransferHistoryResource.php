<?php

namespace App\Http\Resources;

use App\Enums\UserRole;
use App\Models\CioTransferHistory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CioTransferHistory
 */
class CioTransferHistoryResource extends JsonResource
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
            'action' => $this->action,
            'from_status' => $this->from_status,
            'to_status' => $this->to_status,
            'reason' => $this->when(
                $this->action !== 'RECOVERY_INITIATED' || $isPlatformAdmin,
                $this->reason,
            ),
            'actor' => $this->whenLoaded('actor', fn () => [
                'id' => $this->actor->id,
                'name' => $this->actor->name,
            ]),
            'occurred_at' => $this->occurred_at?->toIso8601String(),
        ];
    }
}
