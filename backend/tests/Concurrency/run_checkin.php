<?php

/**
 * Check-in concurrency test.
 *
 * Verifies that concurrent scans of the same QR token succeed exactly once.
 *
 * Run with:
 *   php tests/Concurrency/run_checkin.php
 */

use App\Enums\EventStatus;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\CheckInOfficerApplication;
use App\Models\Event;
use App\Models\Organization;
use App\Models\OrganizationCheckInOfficer;
use App\Models\Ticket;
use App\Models\User;
use App\Models\UserRoleAssignment;
use App\Services\RegistrationService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

require __DIR__.'/support/concurrency.php';

const ATTEMPTS = 20;
const CAPACITY = 5;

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

$migrationExitCode = Artisan::call('migrate', ['--force' => true, '--no-interaction' => true]);

if ($migrationExitCode !== 0) {
    throw new RuntimeException('Temporary database migration failed: '.Artisan::output());
}

$organization = Organization::create([
    'name' => 'Check-in Concurrency Organization',
    'type' => 'BEM',
    'status' => 'ACTIVE',
]);

$event = Event::create([
    'organization_id' => $organization->id,
    'title' => 'Check-in Concurrency Event',
    'description' => 'Event for the check-in concurrency test.',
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
    'name' => 'Check-in Student',
    'email' => 'checkin.student@campusevent.test',
    'password' => bcrypt('password'),
]);

$officer = User::create([
    'name' => 'Check-in Officer',
    'email' => 'checkin.officer@campusevent.test',
    'password' => bcrypt('password'),
]);

UserRoleAssignment::create(['user_id' => $officer->id, 'role' => UserRole::CHECK_IN_OFFICER->value]);
$admin = User::create([
    'name' => 'Check-in Concurrency Admin',
    'email' => 'checkin.admin@campusevent.test',
    'password' => bcrypt('password'),
]);
UserRoleAssignment::create(['user_id' => $admin->id, 'role' => UserRole::SUPER_ADMIN->value]);
$application = CheckInOfficerApplication::create([
    'organization_id' => $organization->id,
    'user_id' => $officer->id,
    'status' => 'APPROVED',
    'reviewed_by' => $admin->id,
    'reviewed_at' => now(),
]);
OrganizationCheckInOfficer::create([
    'organization_id' => $organization->id,
    'user_id' => $officer->id,
    'application_id' => $application->id,
    'approved_by' => $admin->id,
    'approved_at' => now(),
]);
$event->officers()->attach($officer->id);

$registration = $app->make(RegistrationService::class)
    ->register($student, $event);

$token = $registration['ticket_token'];
$ticketId = $registration['registration']->ticket->id;

echo 'Starting '.ATTEMPTS." simultaneous check-ins for the same token...\n";

$worker = __DIR__.'/checkin_worker.php';
$commands = [];

for ($i = 0; $i < ATTEMPTS; $i++) {
    $commands[] = [PHP_BINARY, $worker, $token, (string) $officer->id];
}

$startedAt = microtime(true);
$results = concurrency_run_workers($commands, concurrency_worker_environment($config));
$elapsed = microtime(true) - $startedAt;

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

$attendanceCount = DB::table('attendances')->where('ticket_id', $ticketId)->count();
$ticketStatus = Ticket::findOrFail($ticketId)->status;

$failures = [];

if ($success !== 1) {
    $failures[] = "Expected exactly 1 successful check-in, got {$success}.";
}

if ($rejected !== ATTEMPTS - 1) {
    $failures[] = 'Expected '.(ATTEMPTS - 1)." rejected check-ins, got {$rejected}.";
}

if ($unexpected !== []) {
    $failures[] = 'Unexpected worker output: '.implode(' | ', array_slice($unexpected, 0, 5));
}

if ($attendanceCount !== 1) {
    $failures[] = "Expected 1 attendance row, got {$attendanceCount}.";
}

if ($ticketStatus !== TicketStatus::USED) {
    $failures[] = "Expected ticket status USED, got {$ticketStatus->value}.";
}

printf("Attempts: %d | Success: %d | Rejected (409): %d | Elapsed: %.2fs\n", ATTEMPTS, $success, $rejected, $elapsed);
printf("Ticket status: %s | attendance rows: %d\n", $ticketStatus->value, $attendanceCount);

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

echo "\nPASS: concurrent check-in records attendance exactly once.\n";
