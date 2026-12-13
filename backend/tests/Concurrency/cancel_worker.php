<?php

/**
 * Worker process for the registration-cancellation concurrency test.
 *
 * Usage: php cancel_worker.php <registration_id> <actor_id>
 */

use App\Enums\RegistrationStatus;
use App\Models\Registration;
use App\Models\User;
use App\Services\RegistrationService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;

require __DIR__.'/support/concurrency.php';
require __DIR__.'/../../vendor/autoload.php';

/** @var Application $app */
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$workerId = (int) (getenv('CONCURRENCY_WORKER_ID') ?: 0);

concurrency_wait_for_start($workerId);

$registrationId = (int) ($argv[1] ?? 0);
$actorId = (int) ($argv[2] ?? 0);
$startedAt = microtime(true);

try {
    $registration = $app->make(RegistrationService::class)->cancel(
        Registration::findOrFail($registrationId),
        User::findOrFail($actorId),
        'Concurrent cancellation test.',
    );

    concurrency_emit([
        'ok' => $registration->status === RegistrationStatus::CANCELLED,
        'result' => $registration->status->value,
        'registration_id' => $registration->id,
        'started_at' => $startedAt,
        'finished_at' => microtime(true),
    ]);
} catch (Throwable $exception) {
    concurrency_emit([
        'ok' => false,
        'result' => 'ERROR',
        'message' => $exception::class.': '.$exception->getMessage(),
        'started_at' => $startedAt,
        'finished_at' => microtime(true),
    ]);
}
