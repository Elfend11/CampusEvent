<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function roles(): HasMany
    {
        return $this->hasMany(UserRoleAssignment::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function emailVerificationCode(): HasOne
    {
        return $this->hasOne(EmailVerificationCode::class);
    }

    public function emailChangeCode(): HasOne
    {
        return $this->hasOne(EmailChangeCode::class);
    }

    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'organization_members')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function cioOrganizations(): HasMany
    {
        return $this->hasMany(Organization::class, 'cio_user_id');
    }

    public function officerEvents(): BelongsToMany
    {
        return $this->belongsToMany(Event::class, 'event_officers')
            ->withTimestamps();
    }

    public function staffEvents(): BelongsToMany
    {
        return $this->belongsToMany(Event::class, 'event_officers')
            ->withPivot(['status', 'expires_at'])
            ->wherePivot('status', EventOfficer::STATUS_ACCEPTED)
            ->whereHas('eventOfficers', function ($query) {
                $query->where('user_id', $this->id)
                    ->acceptedAndCurrent();
            });
    }

    public function checkInOfficerApplications(): HasMany
    {
        return $this->hasMany(CheckInOfficerApplication::class);
    }

    public function organizationApplications(): HasMany
    {
        return $this->hasMany(OrganizationApplication::class, 'applicant_user_id');
    }

    public function checkInOfficerOrganizations(): HasMany
    {
        return $this->hasMany(OrganizationCheckInOfficer::class);
    }

    public function hasRole(UserRole $role): bool
    {
        return $this->roles()->where('role', $role->value)->exists();
    }

    /**
     * @param  list<UserRole>  $roles
     */
    public function hasAnyRole(array $roles): bool
    {
        return $this->roles()
            ->whereIn('role', array_map(fn (UserRole $role) => $role->value, $roles))
            ->exists();
    }
}
