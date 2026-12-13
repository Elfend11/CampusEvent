<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class EventOfficer extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'PENDING';

    public const STATUS_ACCEPTED = 'ACCEPTED';

    public const STATUS_REJECTED = 'REJECTED';

    public const STATUS_REVOKED = 'REVOKED';

    public const STATUS_EXPIRED = 'EXPIRED';

    protected $fillable = [
        'event_id',
        'user_id',
        'invited_by',
        'status',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'immutable_datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by')->withTrashed();
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(StaffInvitation::class, 'event_officer_id')
            ->orderBy('invitation_number');
    }

    public function latestInvitation(): HasOne
    {
        return $this->hasOne(StaffInvitation::class, 'event_officer_id')
            ->ofMany('invitation_number', 'max');
    }

    public function history(): HasMany
    {
        return $this->hasMany(StaffAssignmentHistory::class, 'event_officer_id')
            ->orderBy('occurred_at')
            ->orderBy('id');
    }

    public function scopeAcceptedAndCurrent(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_ACCEPTED)
            ->whereHas(
                'latestInvitation',
                fn (Builder $invitation) => $invitation
                    ->where('status', StaffInvitation::STATUS_ACCEPTED),
            );
    }
}
