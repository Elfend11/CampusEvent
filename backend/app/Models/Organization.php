<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Organization extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'cio_user_id' => 'integer',
        ];
    }

    public const STATUS_ACTIVE = 'ACTIVE';

    public const STATUS_INACTIVE = 'INACTIVE';

    public const STATUS_SUSPENDED = 'SUSPENDED';

    protected $fillable = [
        'name',
        'type',
        'status',
        'cio_user_id',
    ];

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(OrganizationMember::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'organization_members')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function checkInOfficer(): HasOne
    {
        return $this->hasOne(OrganizationCheckInOfficer::class);
    }

    public function cio(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cio_user_id');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrganizationStatusHistory::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(OrganizationApplication::class, 'approved_organization_id');
    }

    public function cioTransferRequests(): HasMany
    {
        return $this->hasMany(CioTransferRequest::class);
    }
}
