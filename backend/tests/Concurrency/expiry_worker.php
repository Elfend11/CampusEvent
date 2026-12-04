<?php

/**
 * Worker process for the concurrent reservation expiration test.
 *
 * Usage: php expiry_worker.php
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Artisan;

require __DIR__.'/support/concurrency.php';
require __DIR__.'/../../vendor/autoload.php';

/** @var Application $app */
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$workerId = (int) (getenv('CONCURRENCY_WORKER_ID') ?: 0);

concurrency_wait_for_start($workerId);

$startedAt = microtime(true);

try {
    $exitCode = Artisan::call('registrations:expire');
    $output = trim(Artisan::output());
    $released = (int) (preg_match('/Expired reservations:\s*(\d+)/', $output, $matches) ? $matches[1] : 0);

    concurrency_emit([
        'ok' => $exitCode === 0,
        'result' => $exitCode === 0 ? 'OK' : 'ERROR',
        'status' => $exitCode,
        'message' => $output,
        'released' => $released,
        'started_at' => $startedAt,
        'finished_at' => microtime(true),
    ]);
} catch (Throwable $exception) {
    concurrency_emit([
        'ok' => false,
        'result' => 'ERROR',
        'status' => null,
        'message' => $exception::class.': '.$exception->getMessage(),
        'released' => 0,
        'started_at' => $startedAt,
        'finished_at' => microtime(true),
    ]);
}
