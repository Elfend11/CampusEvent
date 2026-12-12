<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrganizationIdentityKey extends Model
{
    protected $primaryKey = 'identity_key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'identity_key',
        'type',
        'normalized_name',
        'normalized_institution',
        'approved_organization_id',
    ];

    public function approvedOrganization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'approved_organization_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(OrganizationApplication::class, 'identity_key', 'identity_key');
    }
}
