<?php

/**
 * Capacity update vs registration race test.
 *
 * A free event starts with capacity 5. Several organizers try to change the
 * capacity at the same time as many students register. The event row lock and
 * the database CHECK constraint must keep:
 *
 *   sold_count <= capacity, and sold_count == number of successful registrations.
 *
 * Run with:
 *   php tests/Concurrency/run_capacity.php
 */

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\Ticket;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

require __DIR__.'/support/concurrency.php';

const ATTEMPTS = 40;
const INITIAL_CAPACITY = 5;
/** @var array<int, array{0: int, 1: int}> $targets capacity, delay in microseconds */
$targets = [
    [2, 250000],
    [3, 2000000],
    [5, 0],
    [8, 0],
];

$config = concurrency_guard();
$adminPdo = concurrency_create_database($config);
$adminPdo = null;

putenv('DB_DATABASE='.$config['database']);
$databaseCreated = true;

register_shutdown_function(static function () use ($config, &$databaseCreated): void {
    if ($databaseCreated) {
        DB::disconnect();
        concurrency_drop_database($config);
        $databaseCreated = false;
    }
});

require __DIR__.'/../../vendor/autoload.php';

/** @var Application $app */
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

echo "Preparing database and fixtures...\n";

Artisan::call('migrate:fresh', ['--force' => true]);

$organization = Organization::create([
    'name' => 'Capacity Race Organization',
    'type' => 'BEM',
    'status' => 'ACTIVE',
]);

$event = Event::create([
    'organization_id' => $organization->id,
    'title' => 'Capacity Race Event',
    'description' => 'Event for the capacity race test.',
    'location' => 'Test Hall',
    'category' => 'Seminar',
    'registration_start' => now()->subHour(),
    'registration_end' => now()->addHour(),
    'event_start' => now()->addDay(),
    'event_end' => now()->addDay()->addHours(2),
    'capacity' => INITIAL_CAPACITY,
    'reserved_count' => 0,
    'sold_count' => 0,
    'ticket_price' => 0,
    'status' => EventStatus::PUBLISHED,
]);

$userIds = [];
$passwordHash = password_hash('password', PASSWORD_BCRYPT, ['cost' => 4]);
$now = now();

for ($i = 1; $i <= ATTEMPTS; $i++) {
    $userIds[] = DB::table('users')->insertGetId([
        'name' => "Capacity Race Student {$i}",
        'email' => "capacity{$i}@campusevent.test",
        'password' => $passwordHash,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
}

$registrationWorker = __DIR__.'/registration_worker.php';
$capacityWorker = __DIR__.'/capacity_worker.php';
$commands = [];

foreach ($userIds as $userId) {
    $commands[] = [PHP_BINARY, $registrationWorker, (string) $event->id, (string) $userId];
}

foreach ($targets as [$capacity, $delay]) {
    $commands[] = [PHP_BINARY, $capacityWorker, (string) $event->id, (string) $capacity, (string) $delay];
}

echo 'Starting '.ATTEMPTS.' registrations and '.count($targets)." capacity updates together...\n";

$startedAt = microtime(true);
$results = concurrency_run_workers($commands, concurrency_worker_environment($config));
$elapsed = microtime(true) - $startedAt;

$event->refresh();
$registrations = Registration::count();
$tickets = Ticket::count();

$registrationSuccesses = 0;
$capacitySuccesses = 0;
$unexpected = [];

foreach ($results as $index => $result) {
    $isCapacityWorker = $index >= ATTEMPTS;

    if (($result['result'] ?? null) === 'OK') {
        $isCapacityWorker ? $capacitySuccesses++ : $registrationSuccesses++;
    } elseif (($result['result'] ?? null) === 'REJECTED'
        && in_array($result['status'] ?? null, [409, 422], true)) {
        // Expected rejection.
    } else {
        $unexpected[] = json_encode($result);
    }
}

$failures = [];

if ($unexpected !== []) {
    $failures[] = 'Unexpected worker output: '.implode(' | ', array_slice($unexpected, 0, 5));
}

if ($event->sold_count !== $registrationSuccesses) {
    $failures[] = "sold_count {$event->sold_count} != successful registrations {$registrationSuccesses}.";
}

if ($registrations !== $registrationSuccesses) {
    $failures[] = "registration rows {$registrations} != successful registrations {$registrationSuccesses}.";
}

if ($tickets !== $registrationSuccesses) {
    $failures[] = "tickets {$tickets} != successful registrations {$registrationSuccesses}.";
}

if ($event->reserved_count !== 0) {
    $failures[] = "Expected reserved_count 0, got {$event->reserved_count}.";
}

if ($event->sold_count > $event->capacity) {
    $failures[] = "Overselling: sold_count {$event->sold_count} > capacity {$event->capacity}.";
}

if ($event->capacity < 1) {
    $failures[] = "Capacity became invalid: {$event->capacity}.";
}

printf(
    "Attempts: %d | registrations OK: %d | capacity updates OK: %d | rejected: %d | elapsed: %.2fs\n",
    ATTEMPTS,
    $registrationSuccesses,
    $capacitySuccesses,
    count($results) - $registrationSuccesses - $capacitySuccesses - count($unexpected),
    $elapsed,
);
printf(
    "Final event: capacity=%d sold=%d reserved=%d | registrations=%d tickets=%d\n",
    $event->capacity,
    $event->sold_count,
    $event->reserved_count,
    $registrations,
    $tickets,
);

DB::disconnect();
concurrency_drop_database($config);
$databaseCreated = false;

if ($failures !== []) {
    fwrite(STDERR, "\nFAILED\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, " - {$failure}\n");
    }

    exit(1);
}

echo "\nPASS: capacity updates and registrations preserve the inventory invariant.\n";
