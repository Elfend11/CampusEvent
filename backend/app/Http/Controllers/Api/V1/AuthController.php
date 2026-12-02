<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CheckInOfficerApplicationStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterCheckInOfficerRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\CheckInOfficerApplication;
use App\Models\Organization;
use App\Models\OrganizationCheckInOfficer;
use App\Models\User;
use App\Models\UserRoleAssignment;
use App\Services\EmailVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(
        RegisterRequest $request,
        EmailVerificationService $verificationService,
    ): JsonResponse {
        [$user, $code] = DB::transaction(function () use ($request, $verificationService) {
            $user = User::create($request->safe()->only(['name', 'email', 'password']));

            UserRoleAssignment::create([
                'user_id' => $user->id,
                'role' => UserRole::STUDENT->value,
            ]);

            return [$user, $verificationService->prepare($user)];
        });

        $emailSent = $verificationService->deliver($user, $code);

        return response()->json([
            'message' => $emailSent
                ? 'Akun berhasil dibuat. Kode verifikasi telah dikirim ke email Anda.'
                : 'Akun berhasil dibuat, tetapi email verifikasi gagal dikirim. Silakan gunakan kirim ulang kode.',
            'data' => [
                'email' => $user->email,
                'requires_email_verification' => true,
                'email_sent' => $emailSent,
                'resend_after_seconds' => (int) config(
                    'email_verification.resend_cooldown_seconds',
                    60,
                ),
            ],
        ], 201);
    }

    public function registerOfficer(
        RegisterCheckInOfficerRequest $request,
        EmailVerificationService $verificationService,
    ): JsonResponse {
        [$user, $code, $organization] = DB::transaction(function () use ($request, $verificationService) {
            $organization = Organization::query()
                ->whereKey($request->validated('organization_id'))
                ->lockForUpdate()
                ->firstOrFail();

            abort_if(
                $organization->status !== Organization::STATUS_ACTIVE,
                409,
                'Organisasi tidak aktif.',
            );

            $hasActiveOfficer = OrganizationCheckInOfficer::query()
                ->where('organization_id', $organization->id)
                ->exists();

            abort_if(
                $hasActiveOfficer,
                409,
                'Organisasi ini sudah memiliki petugas check-in aktif.',
            );

            $user = User::create($request->safe()->only(['name', 'email', 'password']));

            // The CHECK_IN_OFFICER role is intentionally not assigned here. The
            // application stays pending until a super admin approves it.
            CheckInOfficerApplication::create([
                'organization_id' => $organization->id,
                'user_id' => $user->id,
                'status' => CheckInOfficerApplicationStatus::PENDING,
            ]);

            return [$user, $verificationService->prepare($user), $organization];
        });

        $emailSent = $verificationService->deliver($user, $code);

        return response()->json([
            'message' => $emailSent
                ? 'Pendaftaran petugas check-in berhasil. Verifikasi email, lalu tunggu peninjauan admin platform.'
                : 'Pendaftaran petugas check-in berhasil, tetapi email verifikasi gagal dikirim. Silakan gunakan kirim ulang kode.',
            'data' => [
                'email' => $user->email,
                'account_type' => 'CHECK_IN_OFFICER',
                'organization' => [
                    'id' => $organization->id,
                    'name' => $organization->name,
                ],
                'application_status' => CheckInOfficerApplicationStatus::PENDING->value,
                'requires_email_verification' => true,
                'email_sent' => $emailSent,
                'resend_after_seconds' => (int) config(
                    'email_verification.resend_cooldown_seconds',
                    60,
                ),
            ],
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->only('email', 'password');

        if (! Auth::guard('web')->validate($credentials)) {
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        /** @var User $user */
        $user = User::query()->where('email', $credentials['email'])->firstOrFail();

        if (! $user->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'Email belum diverifikasi. Verifikasi email terlebih dahulu sebelum login.',
                'code' => 'EMAIL_UNVERIFIED',
                'errors' => [
                    'email' => ['Email belum diverifikasi. Verifikasi email terlebih dahulu sebelum login.'],
                ],
            ], 403);
        }

        $applicationGate = $this->officerApplicationGate($user);

        if ($applicationGate !== null) {
            return response()->json($applicationGate, 403);
        }

        Auth::guard('web')->login($user);

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return response()->json([
            'data' => new UserResource($user->load('roles')),
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function officerApplicationGate(User $user): ?array
    {
        if ($user->hasAnyRole([UserRole::SUPER_ADMIN, UserRole::ORGANIZATION_ADMIN])) {
            return null;
        }

        $hasOfficerRole = $user->hasRole(UserRole::CHECK_IN_OFFICER);
        $hasApprovedAssignment = $user->checkInOfficerOrganizations()
            ->whereHas('application', fn ($query) => $query->where(
                'status',
                CheckInOfficerApplicationStatus::APPROVED->value,
            ))
            ->exists();

        if ($hasOfficerRole && $hasApprovedAssignment) {
            return null;
        }

        if ($user->hasRole(UserRole::STUDENT) && ! $hasOfficerRole) {
            return null;
        }

        $application = $user->checkInOfficerApplications()
            ->with('organization:id,name')
            ->latest('id')
            ->first();

        if ($application === null) {
            if ($hasOfficerRole) {
                return $this->officerApplicationBlock(
                    'CIO_DISABLED',
                    'Akun petugas check-in belum memiliki persetujuan aktif.',
                    null,
                );
            }

            return null;
        }

        if ($application->status === CheckInOfficerApplicationStatus::APPROVED) {
            return $this->officerApplicationBlock(
                'CIO_DISABLED',
                'Akun petugas check-in belum memiliki persetujuan aktif.',
                $application,
            );
        }

        if (
            $application->status === CheckInOfficerApplicationStatus::DISABLED &&
            $hasOfficerRole
        ) {
            return null;
        }

        $messages = [
            CheckInOfficerApplicationStatus::PENDING->value => [
                'code' => 'CIO_PENDING',
                'message' => 'Pendaftaran petugas check-in Anda masih menunggu verifikasi admin platform.',
            ],
            CheckInOfficerApplicationStatus::REJECTED->value => [
                'code' => 'CIO_REJECTED',
                'message' => 'Pendaftaran petugas check-in Anda ditolak. Hubungi admin platform untuk informasi lebih lanjut.',
            ],
            CheckInOfficerApplicationStatus::DISABLED->value => [
                'code' => 'CIO_DISABLED',
                'message' => 'Akses petugas check-in Anda telah dinonaktifkan.',
            ],
        ];

        $blocked = $messages[$application->status->value] ?? null;

        if ($blocked === null) {
            return null;
        }

        return $this->officerApplicationBlock(
            $blocked['code'],
            $blocked['message'],
            $application,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function officerApplicationBlock(
        string $code,
        string $message,
        ?CheckInOfficerApplication $application,
    ): array {
        return [
            'message' => $message,
            'code' => $code,
            'errors' => [
                'email' => [$message],
            ],
            'data' => [
                'application_status' => $application?->status->value,
                'organization' => $application?->organization !== null
                    ? [
                        'id' => $application->organization->id,
                        'name' => $application->organization->name,
                    ]
                    : null,
            ],
        ];
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'data' => new UserResource($request->user()->load('roles')),
        ]);
    }

    public function logout(Request $request): Response
    {
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->noContent();
    }
}
