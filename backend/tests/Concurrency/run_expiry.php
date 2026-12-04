<?php

/**
 * Concurrent reservation expiration test.
 *
 * Verifies that several expiration processes running at the same time release
 * each reservation's quota exactly once and never produce negative inventory.
 *
 * Run with:
 *   php tests/Concurrency/run_expiry.php
 */

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

require __DIR__.'/support/concurrency.php';

const PROCESSES = 10;
const RESERVATIONS = 5;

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
    'name' => 'Expiry Concurrency Organization',
    'type' => 'BEM',
    'status' => 'ACTIVE',
]);

$event = Event::create([
    'organization_id' => $organization->id,
    'title' => 'Expiry Concurrency Event',
    'description' => 'Event for the expiry concurrency test.',
    'location' => 'Test Hall',
    'category' => 'Seminar',
    'registration_start' => now()->subHour(),
    'registration_end' => now()->addHour(),
    'event_start' => now()->addDay(),
    'event_end' => now()->addDay()->addHours(2),
    'capacity' => 10,
    'reserved_count' => RESERVATIONS,
    'sold_count' => 0,
    'ticket_price' => 25000,
    'status' => EventStatus::PUBLISHED,
]);

for ($i = 1; $i <= RESERVATIONS; $i++) {
    $student = User::create([
        'name' => "Expiry Student {$i}",
        'email' => "expiry{$i}@campusevent.test",
        'password' => bcrypt('password'),
    ]);

    $registration = Registration::create([
        'user_id' => $student->id,
        'event_id' => $event->id,
        'status' => RegistrationStatus::PENDING,
        'expires_at' => now()->subMinute(),
    ]);

    $registration->payment()->create([
        'amount' => 25000,
        'status' => 'PENDING',
    ]);
}

echo 'Starting '.PROCESSES." simultaneous expiration processes...\n";

$worker = __DIR__.'/expiry_worker.php';
$commands = [];

for ($i = 0; $i < PROCESSES; $i++) {
    $commands[] = [PHP_BINARY, $worker];
}

$startedAt = microtime(true);
$results = concurrency_run_workers($commands, concurrency_worker_environment($config));
$elapsed = microtime(true) - $startedAt;

$event->refresh();
$expired = Registration::where('status', RegistrationStatus::EXPIRED->value)->count();
$tickets = DB::table('tickets')->count();
$totalReleased = array_sum(array_map(
    static fn (array $result) => (int) ($result['released'] ?? 0),
    $results,
));

$failures = [];

foreach ($results as $result) {
    if (($result['result'] ?? null) !== 'OK') {
        $failures[] = 'Worker '.$result['worker'].' failed: '.json_encode($result);
    }
}

if ($expired !== RESERVATIONS) {
    $failures[] = 'Expected '.RESERVATIONS." expired registrations, got {$expired}.";
}

if ((int) $event->reserved_count !== 0) {
    $failures[] = "Expected reserved_count 0, got {$event->reserved_count}.";
}

if ((int) $event->reserved_count < 0) {
    $failures[] = 'reserved_count became negative.';
}

if ((int) $event->sold_count !== 0) {
    $failures[] = "Expected sold_count 0, got {$event->sold_count}.";
}

if ($tickets !== 0) {
    $failures[] = "Expected no tickets, got {$tickets}.";
}

if ($totalReleased !== RESERVATIONS) {
    $failures[] = 'Expected '.RESERVATIONS." total releases across all processes, got {$totalReleased}.";
}

printf("Processes: %d | Elapsed: %.2fs\n", PROCESSES, $elapsed);
printf("Expired: %d | total released: %d | reserved=%d sold=%d tickets=%d\n", $expired, $totalReleased, $event->reserved_count, $event->sold_count, $tickets);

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

echo "\nPASS: concurrent expiration releases quota exactly once.\n";
