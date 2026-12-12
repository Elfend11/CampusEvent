<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationApplication extends Model
{
    public const STATUS_PENDING = 'PENDING';

    public const STATUS_APPROVED = 'APPROVED';

    public const STATUS_REJECTED = 'REJECTED';

    public const TYPE_FORMAL = 'FORMAL';

    public const TYPE_COMMUNITY = 'COMMUNITY';

    protected $fillable = [
        'applicant_user_id',
        'reviewed_by',
        'approved_organization_id',
        'name',
        'type',
        'status',
        'description',
        'category',
        'representative_name',
        'representative_position',
        'representative_email',
        'representative_phone',
        'institution',
        'social_link',
        'normalized_name',
        'normalized_institution',
        'identity_key',
        'pending_identity_key',
        'decision_reason',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'decided_at' => 'datetime',
        ];
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applicant_user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function approvedOrganization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'approved_organization_id');
    }

    public function identityKey(): BelongsTo
    {
        return $this->belongsTo(OrganizationIdentityKey::class, 'identity_key', 'identity_key');
    }
}
