<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffAssignmentHistory extends Model
{
    protected $table = 'staff_assignment_history';

    public $timestamps = false;

    protected $fillable = [
        'event_officer_id',
        'staff_invitation_id',
        'actor_user_id',
        'action',
        'from_status',
        'to_status',
        'reason',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'immutable_datetime',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(EventOfficer::class, 'event_officer_id');
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(StaffInvitation::class, 'staff_invitation_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id')->withTrashed();
    }
}
