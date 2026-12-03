<?php

namespace App\Http\Middleware;

use App\Enums\CheckInOfficerApplicationStatus;
use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCheckInOfficerPortal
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
            abort(403, 'Anda tidak memiliki akses ke portal petugas check-in.');
        }

        $hasApprovedOrDisabledApplication = $user->checkInOfficerApplications()
            ->whereIn('status', [
                CheckInOfficerApplicationStatus::APPROVED->value,
                CheckInOfficerApplicationStatus::DISABLED->value,
            ])
            ->exists();

        abort_unless(
            $hasApprovedOrDisabledApplication,
            403,
            'Pendaftaran petugas check-in belum disetujui.',
        );

        return $next($request);
    }
}
