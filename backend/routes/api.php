<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CheckInController;
use App\Http\Controllers\Api\V1\CheckInOfficerController;
use App\Http\Controllers\Api\V1\CioTransferController;
use App\Http\Controllers\Api\V1\EmailChangeController;
use App\Http\Controllers\Api\V1\EmailVerificationController;
use App\Http\Controllers\Api\V1\EventController;
use App\Http\Controllers\Api\V1\OrganizationApplicationController;
use App\Http\Controllers\Api\V1\OrganizationController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\RegistrationController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\StaffInvitationController;
use App\Http\Controllers\Api\V1\TicketController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', fn () => response()->json([
        'status' => 'ok',
        'service' => 'CampusEvent API',
        'version' => 'v1',
        'time' => now()->toIso8601String(),
    ]));

    Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::post('/auth/register/officer', [AuthController::class, 'registerOfficer'])->middleware('throttle:5,1');
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::post('/auth/verify-otp', [EmailVerificationController::class, 'verify'])->middleware('throttle:10,1');
    Route::post('/auth/resend-otp', [EmailVerificationController::class, 'resend'])->middleware('throttle:5,1');

    Route::get('/events', [EventController::class, 'index']);
    Route::get('/events/{event}', [EventController::class, 'show']);

    Route::get('/check-in/officer-organizations/public', [CheckInOfficerController::class, 'publicOrganizations']);

    Route::middleware(['auth:sanctum', 'throttle:120,1,authenticated-api'])->group(function () {
        Route::get('/auth/user', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::get('/profile', [ProfileController::class, 'show']);
        Route::put('/profile', [ProfileController::class, 'update'])->middleware('throttle:10,1,profile-update');
        Route::post('/profile/email-change', [EmailChangeController::class, 'start'])
            ->middleware('throttle:5,1');
        Route::post('/profile/email-change/resend', [EmailChangeController::class, 'resend'])
            ->middleware('throttle:5,1');
        Route::post('/profile/email-change/verify', [EmailChangeController::class, 'verify'])
            ->middleware('throttle:10,1');

        Route::get('/registrations', [RegistrationController::class, 'index']);
        Route::post('/registrations', [RegistrationController::class, 'store'])
            ->middleware(['throttle:30,1', 'role:STUDENT']);
        Route::get('/registrations/{registration}', [RegistrationController::class, 'show']);

        Route::get('/payments/{payment}', [PaymentController::class, 'show']);
        Route::post('/payments/{payment}/simulate', [PaymentController::class, 'simulate'])
            ->middleware('throttle:30,1');

        Route::get('/tickets', [TicketController::class, 'index']);
        Route::get('/tickets/{ticket}', [TicketController::class, 'show']);

        Route::get('/reports/dashboard', [ReportController::class, 'dashboard']);

        Route::get('/reports/events/{event}', [ReportController::class, 'event']);
        Route::get('/reports/attendance/{event}', [ReportController::class, 'attendance']);

        Route::get('/check-in/history', [CheckInController::class, 'history']);
        Route::post('/tickets/validate', [TicketController::class, 'validateToken'])
            ->middleware('throttle:60,1');
        Route::get('/check-in/events', [CheckInController::class, 'events']);
        Route::post('/check-in/validate', [CheckInController::class, 'validateToken'])
            ->middleware('throttle:60,1');
        Route::get('/staff-invitations/mine', [StaffInvitationController::class, 'mine']);
        Route::post('/staff-invitations/{invitation}/accept', [StaffInvitationController::class, 'accept']);
        Route::post('/staff-invitations/{invitation}/reject', [StaffInvitationController::class, 'reject']);
        Route::get('/staff/events', [StaffInvitationController::class, 'events']);
        Route::get('/staff/dashboard', [StaffInvitationController::class, 'dashboard']);
        Route::get('/events/{event}/staff', [StaffInvitationController::class, 'index']);
        Route::post('/events/{event}/staff-invitations', [StaffInvitationController::class, 'store']);
        Route::post(
            '/events/{event}/staff-assignments/{assignment}/resend',
            [StaffInvitationController::class, 'resend'],
        );
        Route::delete(
            '/events/{event}/staff-assignments/{assignment}',
            [StaffInvitationController::class, 'revoke'],
        );

        Route::get('/check-in/officer-organizations', [CheckInOfficerController::class, 'eligibleOrganizations']);
        Route::get('/check-in/officer-applications/me', [CheckInOfficerController::class, 'myApplications']);
        Route::post('/check-in/officer-applications', [CheckInOfficerController::class, 'apply']);

        Route::get('/organization-applications/mine', [OrganizationApplicationController::class, 'mine'])
            ->middleware('role:STUDENT');
        Route::post('/organization-applications', [OrganizationApplicationController::class, 'store'])
            ->middleware('role:STUDENT');

        Route::get('/cio-transfers/mine', [CioTransferController::class, 'mine']);
        Route::post('/organizations/{organization}/cio-transfers', [CioTransferController::class, 'store']);
        Route::post('/cio-transfers/{transfer}/accept', [CioTransferController::class, 'accept']);
        Route::post('/cio-transfers/{transfer}/decline', [CioTransferController::class, 'decline']);

        Route::middleware('role:SUPER_ADMIN')->prefix('admin/cio-transfers')->group(function () {
            Route::get('/', [CioTransferController::class, 'adminIndex']);
            Route::get('/recovery-organizations', [CioTransferController::class, 'recoveryOrganizations']);
            Route::post('/recovery/{organization}', [CioTransferController::class, 'recover']);
            Route::post('/{transfer}/approve', [CioTransferController::class, 'approve']);
            Route::post('/{transfer}/reject', [CioTransferController::class, 'reject']);
        });

        Route::middleware('role:SUPER_ADMIN')->prefix('admin/organization-applications')->group(function () {
            Route::get('/', [OrganizationApplicationController::class, 'adminIndex']);
            Route::get('/{application}', [OrganizationApplicationController::class, 'adminShow']);
            Route::post('/{application}/approve', [OrganizationApplicationController::class, 'approve']);
            Route::post('/{application}/reject', [OrganizationApplicationController::class, 'reject']);
        });

        Route::middleware('role:SUPER_ADMIN')->group(function () {
            Route::put('/users/{user}/roles', [UserController::class, 'updateRoles']);
            Route::apiResource('users', UserController::class);
        });

        Route::get('/organizations', [OrganizationController::class, 'index']);
        Route::post('/organizations', [OrganizationController::class, 'store']);
        Route::get('/organizations/{organization}', [OrganizationController::class, 'show']);
        Route::put('/organizations/{organization}', [OrganizationController::class, 'update']);
        Route::patch('/organizations/{organization}/status', [OrganizationController::class, 'updateStatus'])
            ->middleware('role:SUPER_ADMIN');
        Route::get('/organizations/{organization}/members', [OrganizationController::class, 'members']);
        Route::post('/organizations/{organization}/members', [OrganizationController::class, 'addMember']);
        Route::put('/organizations/{organization}/members/{user}', [OrganizationController::class, 'updateMember']);
        Route::delete('/organizations/{organization}/members/{user}', [OrganizationController::class, 'removeMember']);

        Route::post('/registrations/{registration}/cancel', [RegistrationController::class, 'cancel']);
        Route::post('/events', [EventController::class, 'store']);
        Route::put('/events/{event}', [EventController::class, 'update']);
        Route::delete('/events/{event}', [EventController::class, 'destroy']);
        Route::patch('/events/{event}/status', [EventController::class, 'updateStatus']);
    });
});
