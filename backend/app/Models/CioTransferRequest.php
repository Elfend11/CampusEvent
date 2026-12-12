<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CioTransferRequest extends Model
{
    public const MODE_STANDARD = 'STANDARD';

    public const MODE_RECOVERY = 'RECOVERY';

    public const STATUS_PENDING_CANDIDATE = 'PENDING_CANDIDATE';

    public const STATUS_PENDING_ADMIN = 'PENDING_ADMIN';

    public const STATUS_DECLINED = 'DECLINED';

    public const STATUS_APPROVED = 'APPROVED';

    public const STATUS_REJECTED = 'REJECTED';

    protected $fillable = [
        'organization_id',
        'old_cio_user_id',
        'candidate_user_id',
        'requested_by_user_id',
        'mode',
        'status',
        'candidate_status',
        'reason',
        'recovery_reason',
        'verification_notes',
        'candidate_response_reason',
        'candidate_responded_at',
        'decided_by_user_id',
        'decision_reason',
        'decided_at',
        'active_organization_id',
    ];

    protected function casts(): array
    {
        return [
            'candidate_responded_at' => 'immutable_datetime',
            'decided_at' => 'immutable_datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function oldCio(): BelongsTo
    {
        return $this->belongsTo(User::class, 'old_cio_user_id')->withTrashed();
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(User::class, 'candidate_user_id')->withTrashed();
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id')->withTrashed();
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by_user_id')->withTrashed();
    }

    public function history(): HasMany
    {
        return $this->hasMany(CioTransferHistory::class, 'cio_transfer_request_id')
            ->orderBy('occurred_at')
            ->orderBy('id');
    }
}
