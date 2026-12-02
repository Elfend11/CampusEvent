<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CheckInController;
use App\Http\Controllers\Api\V1\CheckInOfficerController;
use App\Http\Controllers\Api\V1\EmailVerificationController;
use App\Http\Controllers\Api\V1\EventController;
use App\Http\Controllers\Api\V1\OrganizationController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\RegistrationController;
use App\Http\Controllers\Api\V1\ReportController;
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

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/user', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::get('/profile', [ProfileController::class, 'show']);
        Route::put('/profile', [ProfileController::class, 'update']);

        Route::get('/registrations', [RegistrationController::class, 'index']);
        Route::post('/registrations', [RegistrationController::class, 'store'])
            ->middleware(['throttle:30,1', 'role:STUDENT']);
        Route::get('/registrations/{registration}', [RegistrationController::class, 'show']);

        Route::get('/payments/{payment}', [PaymentController::class, 'show']);
        Route::post('/payments/{payment}/simulate', [PaymentController::class, 'simulate'])
            ->middleware('throttle:30,1');

        Route::get('/tickets', [TicketController::class, 'index']);
        Route::get('/tickets/{ticket}', [TicketController::class, 'show']);

        Route::get('/reports/dashboard', [ReportController::class, 'dashboard'])
            ->middleware('role:SUPER_ADMIN,ORGANIZATION_ADMIN,STUDENT');

        Route::middleware('role:SUPER_ADMIN,ORGANIZATION_ADMIN')->group(function () {
            Route::get('/reports/events/{event}', [ReportController::class, 'event']);
            Route::get('/reports/attendance/{event}', [ReportController::class, 'attendance']);
        });

        Route::middleware(['role:SUPER_ADMIN,CHECK_IN_OFFICER', 'officer.portal'])->group(function () {
            Route::get('/check-in/history', [CheckInController::class, 'history']);
        });

        Route::middleware(['role:SUPER_ADMIN,CHECK_IN_OFFICER', 'active.officer'])->group(function () {
            Route::post('/tickets/validate', [TicketController::class, 'validateToken'])
                ->middleware('throttle:60,1');

            Route::get('/check-in/events', [CheckInController::class, 'events']);
            Route::post('/check-in/validate', [CheckInController::class, 'validateToken'])
                ->middleware('throttle:60,1');
        });

        Route::middleware(['role:CHECK_IN_OFFICER', 'officer.portal'])->group(function () {
            Route::get('/officer/dashboard', [CheckInOfficerController::class, 'dashboard']);
        });

        Route::get('/check-in/officer-organizations', [CheckInOfficerController::class, 'eligibleOrganizations']);
        Route::get('/check-in/officer-applications/me', [CheckInOfficerController::class, 'myApplications']);
        Route::post('/check-in/officer-applications', [CheckInOfficerController::class, 'apply']);

        Route::middleware('role:SUPER_ADMIN')->group(function () {
            Route::get('/check-in/officer-applications', [CheckInOfficerController::class, 'index']);
            Route::post('/check-in/officer-applications/{application}/approve', [CheckInOfficerController::class, 'approve']);
            Route::post('/check-in/officer-applications/{application}/reject', [CheckInOfficerController::class, 'reject']);
            Route::delete('/check-in/officers/{organization}', [CheckInOfficerController::class, 'disable']);
        });

        Route::middleware('role:SUPER_ADMIN')->group(function () {
            Route::put('/users/{user}/roles', [UserController::class, 'updateRoles']);
            Route::apiResource('users', UserController::class);
        });

        Route::middleware('role:SUPER_ADMIN,ORGANIZATION_ADMIN')->group(function () {
            Route::get('/organizations', [OrganizationController::class, 'index']);
            Route::post('/organizations', [OrganizationController::class, 'store']);
            Route::get('/organizations/{organization}', [OrganizationController::class, 'show']);
            Route::put('/organizations/{organization}', [OrganizationController::class, 'update']);
            Route::get('/organizations/{organization}/members', [OrganizationController::class, 'members']);
            Route::post('/organizations/{organization}/members', [OrganizationController::class, 'addMember']);
            Route::put('/organizations/{organization}/members/{user}', [OrganizationController::class, 'updateMember']);
            Route::delete('/organizations/{organization}/members/{user}', [OrganizationController::class, 'removeMember']);
        });

        Route::middleware('role:SUPER_ADMIN,ORGANIZATION_ADMIN')->group(function () {
            Route::post('/registrations/{registration}/cancel', [RegistrationController::class, 'cancel']);
            Route::post('/events', [EventController::class, 'store']);
            Route::put('/events/{event}', [EventController::class, 'update']);
            Route::delete('/events/{event}', [EventController::class, 'destroy']);
            Route::patch('/events/{event}/status', [EventController::class, 'updateStatus']);
            Route::get('/events/{event}/officers', [EventController::class, 'officers']);
            Route::get('/events/{event}/officer-candidate', [EventController::class, 'officerCandidate']);
            Route::post('/events/{event}/officers', [EventController::class, 'assignOfficer']);
            Route::delete('/events/{event}/officers/{user}', [EventController::class, 'removeOfficer']);
        });
    });
});
