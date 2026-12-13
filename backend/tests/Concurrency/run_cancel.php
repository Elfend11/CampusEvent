<?php

/**
 * Registration-cancellation concurrency test.
 *
 * Verifies that simultaneous cancellations release quota and write one audit.
 *
 * Run with:
 *   php tests/Concurrency/run_cancel.php
 */

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TicketStatus;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\RegistrationCancellationAudit;
use App\Models\Ticket;
use App\Models\User;
use App\Services\RegistrationService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

require __DIR__.'/support/concurrency.php';

const ATTEMPTS = 20;
const CAPACITY = 5;

$config = concurrency_guard();
concurrency_create_database($config);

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

echo "Preparing isolated database and fixtures...\n";

$migrationExitCode = Artisan::call('migrate', ['--force' => true, '--no-interaction' => true]);

if ($migrationExitCode !== 0) {
    throw new RuntimeException('Temporary database migration failed: '.Artisan::output());
}

$organization = Organization::create([
    'name' => 'Cancellation Concurrency Organization',
    'type' => 'Community',
    'status' => Organization::STATUS_ACTIVE,
]);

$cio = User::create([
    'name' => 'Cancellation Concurrency CIO',
    'email' => 'cancel.cio@campusevent.test',
    'password' => bcrypt('password'),
]);
$organization->forceFill(['cio_user_id' => $cio->id])->save();

$event = Event::create([
    'organization_id' => $organization->id,
    'title' => 'Cancellation Concurrency Event',
    'description' => 'Event for the cancellation concurrency test.',
    'location' => 'Test Hall',
    'category' => 'Seminar',
    'registration_start' => now()->subHour(),
    'registration_end' => now()->addHour(),
    'event_start' => now()->subHour(),
    'event_end' => now()->addHours(2),
    'capacity' => CAPACITY,
    'reserved_count' => 0,
    'sold_count' => 0,
    'ticket_price' => 0,
    'status' => EventStatus::PUBLISHED,
]);

$student = User::create([
    'name' => 'Cancellation Concurrency Student',
    'email' => 'cancel.student@campusevent.test',
    'password' => bcrypt('password'),
]);

$registration = $app->make(RegistrationService::class)
    ->register($student, $event)['registration'];
$registrationId = $registration->id;
$ticketId = $registration->ticket->id;

echo 'Starting '.ATTEMPTS." simultaneous cancellations...\n";

$worker = __DIR__.'/cancel_worker.php';
$commands = [];

for ($i = 0; $i < ATTEMPTS; $i++) {
    $commands[] = [PHP_BINARY, $worker, (string) $registrationId, (string) $cio->id];
}

$startedAt = microtime(true);
$results = concurrency_run_workers($commands, concurrency_worker_environment($config));
$elapsed = microtime(true) - $startedAt;

$cancelled = 0;
$unexpected = [];

foreach ($results as $result) {
    if (($result['result'] ?? null) === RegistrationStatus::CANCELLED->value) {
        $cancelled++;
    } else {
        $unexpected[] = json_encode($result);
    }
}

$registration = Registration::findOrFail($registrationId);
$event = Event::findOrFail($event->id);
$ticket = Ticket::findOrFail($ticketId);
$auditCount = RegistrationCancellationAudit::query()
    ->where('registration_id', $registrationId)
    ->count();

$failures = [];

if ($cancelled !== ATTEMPTS) {
    $failures[] = 'Expected '.ATTEMPTS." idempotent cancelled results, got {$cancelled}.";
}

if ($unexpected !== []) {
    $failures[] = 'Unexpected worker output: '.implode(' | ', array_slice($unexpected, 0, 5));
}

if ($registration->status !== RegistrationStatus::CANCELLED) {
    $failures[] = 'Expected registration status CANCELLED, got '.$registration->status->value.'.';
}

if ($event->reserved_count !== 0 || $event->sold_count !== 0) {
    $failures[] = "Expected counters to be 0/0, got {$event->reserved_count}/{$event->sold_count}.";
}

if ($ticket->status !== TicketStatus::VOID) {
    $failures[] = 'Expected ticket status VOID, got '.$ticket->status->value.'.';
}

if ($auditCount !== 1) {
    $failures[] = "Expected exactly 1 cancellation audit, got {$auditCount}.";
}

printf("Attempts: %d | Idempotent cancellations: %d | Elapsed: %.2fs\n", ATTEMPTS, $cancelled, $elapsed);
printf(
    "Registration: %s | Counters reserved/sold: %d/%d | Ticket: %s | Audits: %d\n",
    $registration->status->value,
    $event->reserved_count,
    $event->sold_count,
    $ticket->status->value,
    $auditCount,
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

echo "\nPASS: concurrent cancellation preserves counters, voids the ticket, and writes one audit.\n";
