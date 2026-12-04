<?php

/**
 * Worker process for the capacity-vs-registration race test.
 *
 * Usage: php capacity_worker.php <event_id> <capacity>
 */

use App\Models\Event;
use App\Services\EventService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Validation\ValidationException;

require __DIR__.'/support/concurrency.php';
require __DIR__.'/../../vendor/autoload.php';

/** @var Application $app */
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$workerId = (int) (getenv('CONCURRENCY_WORKER_ID') ?: 0);

concurrency_wait_for_start($workerId);

$eventId = (int) ($argv[1] ?? 0);
$capacity = (int) ($argv[2] ?? 0);
$delayMicroseconds = (int) ($argv[3] ?? 0);

if ($delayMicroseconds > 0) {
    usleep($delayMicroseconds);
}

$startedAt = microtime(true);

try {
    $updated = $app->make(EventService::class)->update(
        Event::findOrFail($eventId),
        ['capacity' => $capacity],
    );

    concurrency_emit([
        'ok' => true,
        'result' => 'OK',
        'status' => 200,
        'capacity' => $updated->capacity,
        'started_at' => $startedAt,
        'finished_at' => microtime(true),
    ]);
} catch (ValidationException $exception) {
    concurrency_emit([
        'ok' => false,
        'result' => 'REJECTED',
        'status' => 422,
        'capacity' => null,
        'message' => $exception->getMessage(),
        'started_at' => $startedAt,
        'finished_at' => microtime(true),
    ]);
} catch (Throwable $exception) {
    concurrency_emit([
        'ok' => false,
        'result' => 'ERROR',
        'status' => null,
        'capacity' => null,
        'message' => $exception::class.': '.$exception->getMessage(),
        'started_at' => $startedAt,
        'finished_at' => microtime(true),
    ]);
}
