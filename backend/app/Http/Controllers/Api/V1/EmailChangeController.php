<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\StartEmailChangeRequest;
use App\Http\Requests\Profile\VerifyEmailChangeRequest;
use App\Services\EmailChangeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EmailChangeController extends Controller
{
    public function start(
        StartEmailChangeRequest $request,
        EmailChangeService $service,
    ): JsonResponse {
        $result = $service->start(
            $request->user(),
            $request->validated('new_email'),
        );

        return match ($result['status']) {
            EmailChangeService::STATUS_SENT => response()->json([
                'message' => 'Kode verifikasi dikirim ke alamat email baru.',
                'data' => [
                    'pending_email' => $result['pending_email'],
                    'retry_after' => $result['retry_after'],
                ],
            ]),
            EmailChangeService::STATUS_COOLDOWN => response()->json([
                'message' => 'Tunggu sebelum meminta kode baru.',
                'code' => 'EMAIL_CHANGE_RESEND_COOLDOWN',
                'retry_after' => $result['retry_after'],
            ], 429),
            EmailChangeService::STATUS_EMAIL_TAKEN => response()->json([
                'message' => 'Alamat email sudah digunakan atau sedang diverifikasi.',
                'errors' => ['new_email' => ['Gunakan alamat email lain.']],
            ], 422),
            EmailChangeService::STATUS_SAME_EMAIL => response()->json([
                'message' => 'Alamat email baru harus berbeda dari email saat ini.',
                'errors' => ['new_email' => ['Alamat email tidak berubah.']],
            ], 422),
            EmailChangeService::STATUS_SESSION_REVOCATION_UNAVAILABLE => response()->json([
                'message' => 'Perubahan email belum tersedia karena pencabutan seluruh sesi tidak dapat dijamin.',
                'code' => 'EMAIL_CHANGE_SESSION_REVOCATION_UNAVAILABLE',
            ], 503),
            default => response()->json([
                'message' => 'OTP tidak dapat dikirim. Silakan coba kembali setelah jeda pengiriman.',
                'code' => 'EMAIL_CHANGE_DELIVERY_FAILED',
                'retry_after' => $result['retry_after'] ?? 0,
            ], 503),
        };
    }

    public function resend(
        Request $request,
        EmailChangeService $service,
    ): JsonResponse {
        $result = $service->resend($request->user());

        return match ($result['status']) {
            EmailChangeService::STATUS_SENT => response()->json([
                'message' => 'Kode verifikasi baru dikirim.',
                'data' => [
                    'pending_email' => $result['pending_email'],
                    'retry_after' => $result['retry_after'],
                ],
            ]),
            EmailChangeService::STATUS_COOLDOWN => response()->json([
                'message' => 'Tunggu sebelum meminta kode baru.',
                'code' => 'EMAIL_CHANGE_RESEND_COOLDOWN',
                'retry_after' => $result['retry_after'],
            ], 429),
            EmailChangeService::STATUS_SESSION_REVOCATION_UNAVAILABLE => response()->json([
                'message' => 'Perubahan email belum tersedia karena pencabutan seluruh sesi tidak dapat dijamin.',
                'code' => 'EMAIL_CHANGE_SESSION_REVOCATION_UNAVAILABLE',
            ], 503),
            default => response()->json([
                'message' => 'Tidak ada perubahan email yang menunggu verifikasi.',
                'code' => 'EMAIL_CHANGE_NOT_PENDING',
            ], 422),
        };
    }

    public function verify(
        VerifyEmailChangeRequest $request,
        EmailChangeService $service,
    ): JsonResponse {
        $result = $service->verify(
            $request->user(),
            $request->validated('code'),
        );

        if ($result['status'] !== EmailChangeService::STATUS_VERIFIED) {
            $message = match ($result['status']) {
                EmailChangeService::STATUS_EXPIRED => 'Kode verifikasi sudah kedaluwarsa. Mulai kembali perubahan email.',
                EmailChangeService::STATUS_TOO_MANY_ATTEMPTS => 'Terlalu banyak percobaan. Mulai kembali perubahan email.',
                EmailChangeService::STATUS_NO_PENDING => 'Tidak ada perubahan email yang menunggu verifikasi.',
                EmailChangeService::STATUS_SESSION_REVOCATION_UNAVAILABLE => 'Perubahan email belum tersedia karena pencabutan seluruh sesi tidak dapat dijamin.',
                default => 'Kode verifikasi tidak valid.',
            };

            return response()->json([
                'message' => $message,
                'code' => $result['status'] === EmailChangeService::STATUS_SESSION_REVOCATION_UNAVAILABLE
                    ? 'EMAIL_CHANGE_SESSION_REVOCATION_UNAVAILABLE'
                    : 'EMAIL_CHANGE_'.strtoupper($result['status']),
                'errors' => ['code' => [$message]],
            ], $result['status'] === EmailChangeService::STATUS_SESSION_REVOCATION_UNAVAILABLE ? 503 : 422);
        }

        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json([
            'message' => $result['notification_sent']
                ? 'Email berhasil diperbarui. Silakan login kembali.'
                : 'Email berhasil diperbarui, tetapi notifikasi ke email lama gagal dikirim. Silakan hubungi administrator.',
            'data' => [
                'notification_sent' => $result['notification_sent'],
                'requires_login' => true,
            ],
        ]);
    }
}
