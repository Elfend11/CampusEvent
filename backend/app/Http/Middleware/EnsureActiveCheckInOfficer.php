<?php

namespace App\Http\Middleware;

use App\Enums\CheckInOfficerApplicationStatus;
use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveCheckInOfficer
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort(401, 'Unauthenticated.');
        }

        if (
            ! $user->hasRole(UserRole::CHECK_IN_OFFICER)
            || $user->hasAnyRole([UserRole::SUPER_ADMIN, UserRole::ORGANIZATION_ADMIN])
        ) {
            abort(403, 'Anda tidak memiliki akses untuk tindakan ini.');
        }

        $hasApprovedAssignment = $user->checkInOfficerOrganizations()
            ->whereHas('application', fn ($query) => $query->where(
                'status',
                CheckInOfficerApplicationStatus::APPROVED->value,
            ))
            ->exists();

        if (! $hasApprovedAssignment) {
            abort(403, 'Akun petugas check-in belum aktif atau telah dinonaktifkan.');
        }

        return $next($request);
    }
}
