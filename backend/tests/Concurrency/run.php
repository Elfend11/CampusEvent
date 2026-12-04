<?php

/**
 * Registration concurrency test.
 *
 * Verifies the reservation invariant under 100 simultaneous registration
 * attempts for an event with only 5 available tickets.
 *
 * Two scenarios are executed:
 * - paid event: 5 tickets are reserved (reserved_count = 5, sold_count = 0);
 * - free event: 5 tickets are sold immediately (sold_count = 5, tickets = 5).
 *
 * The runner creates a unique, allow-listed MySQL test database, starts every
 * worker before releasing a shared start barrier, and drops only the database it
 * created. It never touches a development or production database.
 *
 * Run with:
 *   php tests/Concurrency/run.php
 */

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\Ticket;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

require __DIR__.'/support/concurrency.php';

const ATTEMPTS = 100;
const CAPACITY = 5;
const PRICE = 25000;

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

/**
 * @return array{event: Event, userIds: list<int>}
 */
function prepareScenario(bool $paid): array
{
    echo 'Preparing database and fixtures ('.($paid ? 'paid' : 'free')." event)...\n";

    Artisan::call('migrate:fresh', ['--force' => true]);

    $organization = Organization::create([
        'name' => 'Concurrency Test Organization',
        'type' => 'BEM',
        'status' => 'ACTIVE',
    ]);

    $event = Event::create([
        'organization_id' => $organization->id,
        'title' => 'Concurrency Test Event',
        'description' => 'Event for the concurrency test.',
        'location' => 'Test Hall',
        'category' => 'Seminar',
        'registration_start' => now()->subHour(),
        'registration_end' => now()->addHour(),
        'event_start' => now()->addDay(),
        'event_end' => now()->addDay()->addHours(2),
        'capacity' => CAPACITY,
        'reserved_count' => 0,
        'sold_count' => 0,
        'ticket_price' => $paid ? PRICE : 0,
        'status' => EventStatus::PUBLISHED,
    ]);

    $userIds = [];
    $passwordHash = password_hash('password', PASSWORD_BCRYPT, ['cost' => 4]);
    $now = now();

    for ($i = 1; $i <= ATTEMPTS; $i++) {
        $userIds[] = DB::table('users')->insertGetId([
            'name' => "Concurrency Student {$i}",
            'email' => "concurrency{$i}@campusevent.test",
            'password' => $passwordHash,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    return ['event' => $event, 'userIds' => $userIds];
}

/**
 * @param  list<int>  $userIds
 * @return list<array<string, mixed>>
 */
function runWorkers(int $eventId, array $userIds, array $config): array
{
    $worker = __DIR__.'/registration_worker.php';
    $commands = [];

    foreach ($userIds as $userId) {
        $commands[] = [PHP_BINARY, $worker, (string) $eventId, (string) $userId];
    }

    return concurrency_run_workers($commands, concurrency_worker_environment($config));
}

/**
 * @param  list<array<string, mixed>>  $results
 * @return list<string>
 */
function verifyScenario(Event $event, array $results, bool $paid): array
{
    $success = 0;
    $rejected = 0;
    $unexpected = [];

    foreach ($results as $result) {
        if (($result['result'] ?? null) === 'OK') {
            $success++;
        } elseif (($result['result'] ?? null) === 'REJECTED' && ($result['status'] ?? null) === 409) {
            $rejected++;
        } else {
            $unexpected[] = json_encode($result);
        }
    }

    $event->refresh();

    $registrations = Registration::count();
    $tickets = Ticket::count();
    $payments = Payment::count();

    $failures = [];

    if ($success !== CAPACITY) {
        $failures[] = 'Expected '.CAPACITY." successful registrations, got {$success}.";
    }

    if ($rejected !== ATTEMPTS - CAPACITY) {
        $failures[] = 'Expected '.(ATTEMPTS - CAPACITY)." rejected requests, got {$rejected}.";
    }

    if ($unexpected !== []) {
        $failures[] = 'Unexpected worker output: '.implode(' | ', array_slice($unexpected, 0, 5));
    }

    if ($registrations !== CAPACITY) {
        $failures[] = 'Expected '.CAPACITY." registration rows, got {$registrations}.";
    }

    if ($paid) {
        if ($event->reserved_count !== CAPACITY) {
            $failures[] = 'Expected reserved_count '.CAPACITY.", got {$event->reserved_count}.";
        }

        if ($event->sold_count !== 0) {
            $failures[] = "Expected sold_count 0, got {$event->sold_count}.";
        }

        if ($tickets !== 0) {
            $failures[] = "Expected no tickets before payment, got {$tickets}.";
        }

        if ($payments !== CAPACITY) {
            $failures[] = 'Expected '.CAPACITY." pending payments, got {$payments}.";
        }
    } else {
        if ($event->sold_count !== CAPACITY) {
            $failures[] = 'Expected sold_count '.CAPACITY.", got {$event->sold_count}.";
        }

        if ($event->reserved_count !== 0) {
            $failures[] = "Expected reserved_count 0, got {$event->reserved_count}.";
        }

        if ($tickets !== CAPACITY) {
            $failures[] = 'Expected '.CAPACITY." tickets, got {$tickets}.";
        }

        if ($payments !== 0) {
            $failures[] = "Expected no payments for a free event, got {$payments}.";
        }
    }

    if ($event->sold_count + $event->reserved_count > $event->capacity) {
        $failures[] = 'Overselling detected: sold + reserved exceeds capacity.';
    }

    if ($event->sold_count < 0 || $event->reserved_count < 0) {
        $failures[] = 'Negative inventory detected.';
    }

    $startedAt = min(array_map(static fn (array $result) => $result['started_at'] ?? INF, $results));
    $finishedAt = max(array_map(static fn (array $result) => $result['finished_at'] ?? 0, $results));

    printf(
        "Mode: %s | Attempts: %d | Success: %d | Rejected (409): %d\n",
        $paid ? 'paid' : 'free',
        ATTEMPTS,
        $success,
        $rejected,
    );
    printf(
        "Event state: sold_count=%d reserved_count=%d capacity=%d | registrations=%d tickets=%d payments=%d\n",
        $event->sold_count,
        $event->reserved_count,
        $event->capacity,
        $registrations,
        $tickets,
        $payments,
    );
    printf("Worker window: %.3fs (all workers released by one barrier)\n", $finishedAt - $startedAt);

    return $failures;
}

$allFailures = [];

foreach ([true, false] as $paid) {
    ['event' => $event, 'userIds' => $userIds] = prepareScenario($paid);

    echo 'Starting '.ATTEMPTS.' simultaneous registration attempts for '.CAPACITY.' tickets...'."\n";

    $startedAt = microtime(true);
    $results = runWorkers($event->id, $userIds, $config);
    $elapsed = microtime(true) - $startedAt;

    printf("Elapsed wall time: %.2fs\n", $elapsed);

    foreach (verifyScenario($event, $results, $paid) as $failure) {
        $allFailures[] = ($paid ? '[paid] ' : '[free] ').$failure;
    }
}

DB::disconnect();
concurrency_drop_database($config);
$databaseCreated = false;

if ($allFailures !== []) {
    fwrite(STDERR, "\nFAILED\n");
    foreach ($allFailures as $failure) {
        fwrite(STDERR, " - {$failure}\n");
    }

    exit(1);
}

echo "\nPASS: no overselling under concurrent registration (paid and free).\n";
