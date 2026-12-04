<?php

/**
 * Worker process for the payment confirmation concurrency test.
 *
 * Usage: php payment_worker.php <payment_id>
 */

use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;

require __DIR__.'/support/concurrency.php';
require __DIR__.'/../../vendor/autoload.php';

/** @var Application $app */
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$workerId = (int) (getenv('CONCURRENCY_WORKER_ID') ?: 0);

concurrency_wait_for_start($workerId);

$paymentId = (int) ($argv[1] ?? 0);
$startedAt = microtime(true);

try {
    $result = $app->make(PaymentService::class)->simulate(
        Payment::findOrFail($paymentId),
        true,
    );

    concurrency_emit([
        'ok' => $result['error'] === null,
        'result' => $result['error'] === null ? 'OK' : 'REJECTED',
        'status' => $result['status'],
        'message' => $result['error'],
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
