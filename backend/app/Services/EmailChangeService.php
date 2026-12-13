<?php

namespace App\Services;

use App\Mail\EmailChangedNotification;
use App\Mail\EmailChangeVerificationCode;
use App\Models\EmailChangeCode;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Throwable;

class EmailChangeService
{
    public const STATUS_SENT = 'sent';

    public const STATUS_COOLDOWN = 'cooldown';

    public const STATUS_EMAIL_TAKEN = 'email_taken';

    public const STATUS_SAME_EMAIL = 'same_email';

    public const STATUS_NO_PENDING = 'no_pending';

    public const STATUS_INVALID = 'invalid';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_TOO_MANY_ATTEMPTS = 'too_many_attempts';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_DELIVERY_FAILED = 'delivery_failed';

    public const STATUS_SESSION_REVOCATION_UNAVAILABLE = 'session_revocation_unavailable';

    /**
     * @return array{status: string, pending_email?: string, retry_after?: int}
     */
    public function start(User $user, string $newEmail): array
    {
        $newEmail = mb_strtolower(trim($newEmail));

        if (mb_strtolower($user->email) === $newEmail) {
            return ['status' => self::STATUS_SAME_EMAIL];
        }

        if (! $this->canRevokeAllSessions()) {
            return ['status' => self::STATUS_SESSION_REVOCATION_UNAVAILABLE];
        }

        $code = $this->generateCode();
        $codeHash = Hash::make($code);

        try {
            $outcome = DB::transaction(function () use ($user, $newEmail, $code, $codeHash): array {
                $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);

                if (mb_strtolower($lockedUser->email) === $newEmail) {
                    return ['status' => self::STATUS_SAME_EMAIL];
                }

                $existingCode = EmailChangeCode::query()
                    ->where('user_id', $lockedUser->id)
                    ->lockForUpdate()
                    ->first();

                if ($lockedUser->pending_email === $newEmail && $existingCode?->sent_at !== null) {
                    $retryAfter = $this->remainingCooldownSeconds($existingCode);

                    if ($retryAfter > 0) {
                        return [
                            'status' => self::STATUS_COOLDOWN,
                            'retry_after' => $retryAfter,
                        ];
                    }
                }

                $conflictingUser = User::query()
                    ->where('email_reservation_key', $newEmail)
                    ->where('id', '!=', $lockedUser->id)
                    ->first();

                if ($conflictingUser !== null) {
                    if ($conflictingUser->pending_email !== $newEmail) {
                        return ['status' => self::STATUS_EMAIL_TAKEN];
                    }

                    $conflictingUser = User::query()
                        ->whereKey($conflictingUser->id)
                        ->lockForUpdate()
                        ->firstOrFail();
                    $expiredCode = EmailChangeCode::query()
                        ->where('user_id', $conflictingUser->id)
                        ->lockForUpdate()
                        ->first();

                    if ($expiredCode !== null && ! $expiredCode->isExpired()) {
                        return ['status' => self::STATUS_EMAIL_TAKEN];
                    }

                    $conflictingUser->pending_email = null;
                    $conflictingUser->save();
                    $expiredCode?->delete();
                }

                $lockedUser->pending_email = $newEmail;
                $lockedUser->save();

                EmailChangeCode::query()->updateOrCreate(
                    ['user_id' => $lockedUser->id],
                    [
                        'code_hash' => $codeHash,
                        'attempts' => 0,
                        'expires_at' => now()->addMinutes($this->expiresAfterMinutes()),
                        'sent_at' => now(),
                    ],
                );

                return [
                    'status' => self::STATUS_SENT,
                    'pending_email' => $newEmail,
                    'name' => $lockedUser->name,
                    'code' => $code,
                ];
            }, 3);
        } catch (QueryException $exception) {
            if ($this->isUniqueConstraintViolation($exception)) {
                return ['status' => self::STATUS_EMAIL_TAKEN];
            }

            throw $exception;
        }

        if ($outcome['status'] !== self::STATUS_SENT) {
            return $outcome;
        }

        if (! $this->deliverCode($outcome['name'], $outcome['pending_email'], $outcome['code'], $user->id)) {
            return [
                'status' => self::STATUS_DELIVERY_FAILED,
                'retry_after' => $this->resendCooldownSeconds(),
            ];
        }

        return [
            'status' => self::STATUS_SENT,
            'pending_email' => $outcome['pending_email'],
            'retry_after' => $this->resendCooldownSeconds(),
        ];
    }

    /**
     * @return array{status: string, pending_email?: string, retry_after?: int}
     */
    public function resend(User $user): array
    {
        if (! $this->canRevokeAllSessions()) {
            return ['status' => self::STATUS_SESSION_REVOCATION_UNAVAILABLE];
        }

        $code = $this->generateCode();
        $codeHash = Hash::make($code);

        $outcome = DB::transaction(function () use ($user, $code, $codeHash): array {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($lockedUser->pending_email === null) {
                return ['status' => self::STATUS_NO_PENDING];
            }

            $record = EmailChangeCode::query()
                ->where('user_id', $lockedUser->id)
                ->lockForUpdate()
                ->first();

            if ($record?->sent_at !== null) {
                $retryAfter = $this->remainingCooldownSeconds($record);

                if ($retryAfter > 0) {
                    return [
                        'status' => self::STATUS_COOLDOWN,
                        'retry_after' => $retryAfter,
                    ];
                }
            }

            EmailChangeCode::query()->updateOrCreate(
                ['user_id' => $lockedUser->id],
                [
                    'code_hash' => $codeHash,
                    'attempts' => 0,
                    'expires_at' => now()->addMinutes($this->expiresAfterMinutes()),
                    'sent_at' => now(),
                ],
            );

            return [
                'status' => self::STATUS_SENT,
                'pending_email' => $lockedUser->pending_email,
                'name' => $lockedUser->name,
                'code' => $code,
            ];
        }, 3);

        if ($outcome['status'] !== self::STATUS_SENT) {
            return $outcome;
        }

        if (! $this->deliverCode($outcome['name'], $outcome['pending_email'], $outcome['code'], $user->id)) {
            return [
                'status' => self::STATUS_DELIVERY_FAILED,
                'retry_after' => $this->resendCooldownSeconds(),
            ];
        }

        return [
            'status' => self::STATUS_SENT,
            'pending_email' => $outcome['pending_email'],
            'retry_after' => $this->resendCooldownSeconds(),
        ];
    }

    /**
     * @return array{status: string, old_email?: string, new_email?: string, name?: string, notification_sent?: bool}
     */
    public function verify(User $user, string $code): array
    {
        if (! $this->canRevokeAllSessions()) {
            return ['status' => self::STATUS_SESSION_REVOCATION_UNAVAILABLE];
        }

        $outcome = DB::transaction(function () use ($user, $code): array {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);
            $record = EmailChangeCode::query()
                ->where('user_id', $lockedUser->id)
                ->lockForUpdate()
                ->first();

            if ($lockedUser->pending_email === null || $record === null) {
                return ['status' => self::STATUS_NO_PENDING];
            }

            if ($record->isExpired()) {
                $lockedUser->pending_email = null;
                $lockedUser->save();
                $record->delete();

                return ['status' => self::STATUS_EXPIRED];
            }

            if ($record->hasExceededAttempts()) {
                return ['status' => self::STATUS_TOO_MANY_ATTEMPTS];
            }

            if (! Hash::check($code, $record->code_hash)) {
                $record->increment('attempts');

                return $record->fresh()->hasExceededAttempts()
                    ? ['status' => self::STATUS_TOO_MANY_ATTEMPTS]
                    : ['status' => self::STATUS_INVALID];
            }

            $oldEmail = $lockedUser->email;
            $newEmail = $lockedUser->pending_email;

            $lockedUser->email = $newEmail;
            $lockedUser->pending_email = null;
            $lockedUser->markEmailAsVerified();
            $lockedUser->save();
            $lockedUser->tokens()->delete();

            DB::connection(config('session.connection'))
                ->table(config('session.table'))
                ->where('user_id', $lockedUser->id)
                ->delete();

            $record->delete();

            return [
                'status' => self::STATUS_VERIFIED,
                'old_email' => $oldEmail,
                'new_email' => $newEmail,
                'name' => $lockedUser->name,
            ];
        }, 3);

        if ($outcome['status'] !== self::STATUS_VERIFIED) {
            return $outcome;
        }

        $notificationSent = $this->notifyOldAddress(
            $outcome['name'],
            $outcome['new_email'],
            $outcome['old_email'],
            $user->id,
        );

        return [
            ...$outcome,
            'notification_sent' => $notificationSent,
        ];
    }

    private function deliverCode(string $name, string $email, string $code, int $userId): bool
    {
        try {
            Mail::to($email)->send(new EmailChangeVerificationCode($name, $code));

            return true;
        } catch (Throwable $exception) {
            Log::error('Gagal mengirim OTP perubahan email.', [
                'user_id' => $userId,
                'exception' => $exception::class,
            ]);

            return false;
        }
    }

    private function notifyOldAddress(string $name, string $newEmail, string $oldEmail, int $userId): bool
    {
        try {
            Mail::to($oldEmail)->send(new EmailChangedNotification($name, $newEmail));

            return true;
        } catch (Throwable $exception) {
            Log::error('Gagal mengirim notifikasi perubahan email ke alamat lama.', [
                'user_id' => $userId,
                'exception' => $exception::class,
            ]);

            return false;
        }
    }

    private function generateCode(): string
    {
        $length = max(4, (int) config('email_verification.code_length', 6));
        $maximum = (10 ** $length) - 1;

        return str_pad(
            (string) random_int(0, $maximum),
            $length,
            '0',
            STR_PAD_LEFT,
        );
    }

    private function remainingCooldownSeconds(EmailChangeCode $record): int
    {
        $availableAt = $record->sent_at->copy()->addSeconds($this->resendCooldownSeconds());

        return max(0, $availableAt->getTimestamp() - now()->getTimestamp());
    }

    private function expiresAfterMinutes(): int
    {
        return max(1, (int) config('email_verification.expires_after_minutes', 10));
    }

    private function resendCooldownSeconds(): int
    {
        return max(0, (int) config('email_verification.resend_cooldown_seconds', 60));
    }

    private function canRevokeAllSessions(): bool
    {
        $connection = config('session.connection');

        return config('session.driver') === 'database'
            && ($connection === null || $connection === DB::getDefaultConnection())
            && Schema::connection($connection)->hasTable(config('session.table'));
    }

    private function isUniqueConstraintViolation(QueryException $exception): bool
    {
        return ($exception->errorInfo[0] ?? null) === '23000'
            && (int) ($exception->errorInfo[1] ?? 0) === 1062;
    }
}
