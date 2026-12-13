<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffInvitation extends Model
{
    public const STATUS_PENDING = 'PENDING';

    public const STATUS_ACCEPTED = 'ACCEPTED';

    public const STATUS_REJECTED = 'REJECTED';

    public const STATUS_REVOKED = 'REVOKED';

    public const STATUS_EXPIRED = 'EXPIRED';

    protected $fillable = [
        'event_officer_id',
        'invited_by',
        'invitation_number',
        'status',
        'expires_at',
        'responded_at',
        'response_reason',
    ];

    protected function casts(): array
    {
        return [
            'invitation_number' => 'integer',
            'expires_at' => 'immutable_datetime',
            'responded_at' => 'immutable_datetime',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(EventOfficer::class, 'event_officer_id');
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by')->withTrashed();
    }
}
