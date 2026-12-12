<?php

/**
 * Worker process for the registration concurrency test.
 *
 * Usage: php registration_worker.php <event_id> <user_id>
 */

use App\Models\Event;
use App\Models\User;
use App\Services\RegistrationService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Symfony\Component\HttpKernel\Exception\HttpException;

require __DIR__.'/support/concurrency.php';
require __DIR__.'/../../vendor/autoload.php';

/** @var Application $app */
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$workerId = (int) (getenv('CONCURRENCY_WORKER_ID') ?: 0);

concurrency_wait_for_start($workerId);

$eventId = (int) ($argv[1] ?? 0);
$userId = (int) ($argv[2] ?? 0);
$startedAt = microtime(true);

try {
    $result = $app->make(RegistrationService::class)->register(
        User::findOrFail($userId),
        Event::findOrFail($eventId),
    );

    concurrency_emit([
        'ok' => true,
        'result' => 'OK',
        'status' => $result['registration']->status->value,
        'started_at' => $startedAt,
        'finished_at' => microtime(true),
    ]);
} catch (HttpException $exception) {
    concurrency_emit([
        'ok' => false,
        'result' => 'REJECTED',
        'status' => $exception->getStatusCode(),
        'message' => $exception->getMessage(),
        'started_at' => $startedAt,
        'finished_at' => microtime(true),
    ]);
} catch (Throwable $exception) {
    concurrency_emit([
        'ok' => false,
        'result' => 'ERROR',
        'status' => null,
        'message' => $exception::class.': '.$exception->getMessage(),
        'started_at' => $startedAt,
        'finished_at' => microtime(true),
    ]);
}
