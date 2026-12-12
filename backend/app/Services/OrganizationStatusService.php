<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\OrganizationStatusHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OrganizationStatusService
{
    public function update(
        Organization $organization,
        string $newStatus,
        User $actor,
        string $reason,
    ): Organization {
        return DB::transaction(function () use ($organization, $newStatus, $actor, $reason) {
            $locked = Organization::query()
                ->whereKey($organization->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === $newStatus) {
                return $locked;
            }

            $oldStatus = $locked->status;
            $changedAt = now();

            $locked->update(['status' => $newStatus]);

            OrganizationStatusHistory::create([
                'organization_id' => $locked->id,
                'actor_id' => $actor->id,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'reason' => $reason,
                'changed_at' => $changedAt,
            ]);

            return $locked;
        }, 3);
    }
}
