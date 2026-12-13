<?php

/**
 * Reproduces the exact presentation case: 95 of 100 tickets are sold, then
 * 100 distinct students concurrently compete for the remaining five.
 *
 * Run with:
 *   php tests/Concurrency/run_overselling.php
 */

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\Ticket;
use App\Models\User;
use App\Models\UserRoleAssignment;
use App\Services\RegistrationService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

require __DIR__.'/support/concurrency.php';

const OVERSELLING_ATTEMPTS = 100;
const OVERSELLING_CAPACITY = 100;
const OVERSELLING_INITIAL_SOLD = 95;

$config = concurrency_guard();
$adminPdo = concurrency_create_database($config);
$adminPdo = null;
$databaseCreated = true;
$isolatedConfigCache = sys_get_temp_dir().DIRECTORY_SEPARATOR.'campusevent-config-'.bin2hex(random_bytes(8)).'.php';

putenv('DB_DATABASE='.$config['database']);
putenv('APP_CONFIG_CACHE='.$isolatedConfigCache);

register_shutdown_function(static function () use ($config, &$databaseCreated): void {
    if ($databaseCreated) {
        if (class_exists(DB::class)) {
            DB::disconnect();
        }

        concurrency_drop_database($config);
        $databaseCreated = false;
    }
});

require __DIR__.'/../../vendor/autoload.php';

/** @var Application $app */
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

/**
 * @return array{
 *     event: Event,
 *     initial_state: array<string, int>,
 *     initial_user_ids: list<int>,
 *     contender_user_ids: list<int>
 * }
 */
function prepareOversellingScenario(): array
{
    echo "Preparing an isolated MySQL scenario with 95 of 100 tickets already sold...\n";

    $migrationExitCode = Artisan::call('migrate:fresh', ['--force' => true]);
    if ($migrationExitCode !== 0) {
        throw new RuntimeException("Isolated test database migration failed with exit code {$migrationExitCode}.");
    }

    $organization = Organization::query()->create([
        'name' => 'Exact Overselling Test Organization',
        'type' => 'Community',
        'status' => Organization::STATUS_ACTIVE,
    ]);

    $now = now('Asia/Makassar');
    $event = Event::query()->create([
        'organization_id' => $organization->id,
        'title' => '100 Requests for the Last 5 Tickets',
        'description' => 'Dedicated concurrency test fixture.',
        'location' => 'Test Hall',
        'category' => 'Concurrency Test',
        'registration_start' => $now->copy()->subHour(),
        'registration_end' => $now->copy()->addHour(),
        'event_start' => $now->copy()->addDay(),
        'event_end' => $now->copy()->addDay()->addHours(2),
        'capacity' => OVERSELLING_CAPACITY,
        'reserved_count' => 0,
        'sold_count' => 0,
        'ticket_price' => 0,
        'status' => EventStatus::PUBLISHED,
    ]);

    $initialUserIds = [];
    $contenderUserIds = [];
    $passwordHash = password_hash('local-concurrency-test-only', PASSWORD_BCRYPT, ['cost' => 4]);
    $timestamp = now();

    for ($number = 1; $number <= OVERSELLING_INITIAL_SOLD + OVERSELLING_ATTEMPTS; $number++) {
        $email = sprintf('overselling%03d@campusevent.test', $number);
        $userId = DB::table('users')->insertGetId([
            'name' => sprintf('Overselling Student %03d', $number),
            'email' => $email,
            'password' => $passwordHash,
            'email_verified_at' => $timestamp,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);

        UserRoleAssignment::query()->create([
            'user_id' => $userId,
            'role' => UserRole::STUDENT,
        ]);

        if ($number <= OVERSELLING_INITIAL_SOLD) {
            $initialUserIds[] = $userId;
        } else {
            $contenderUserIds[] = $userId;
        }
    }

    $registrationService = app(RegistrationService::class);
    $initialUsers = User::query()->whereIn('id', $initialUserIds)->get()->keyBy('id');

    foreach ($initialUserIds as $userId) {
        $registrationService->register($initialUsers[$userId], $event);
    }

    $event->refresh();
    $initialRegistrations = Registration::query()->where('event_id', $event->id)->count();
    $initialTickets = Ticket::query()
        ->whereHas('registration', fn ($query) => $query->where('event_id', $event->id))
        ->count();

    if (
        $event->capacity !== OVERSELLING_CAPACITY
        || $event->sold_count !== OVERSELLING_INITIAL_SOLD
        || $event->reserved_count !== 0
        || $event->availableQuota() !== 5
        || $initialRegistrations !== OVERSELLING_INITIAL_SOLD
        || $initialTickets !== OVERSELLING_INITIAL_SOLD
    ) {
        throw new RuntimeException('The initial scenario did not reach exactly 95 sold and 5 available tickets.');
    }

    return [
        'event' => $event,
        'initial_state' => [
            'capacity' => $event->capacity,
            'sold_count' => $event->sold_count,
            'reserved_count' => $event->reserved_count,
            'available' => $event->availableQuota(),
            'registrations' => $initialRegistrations,
            'tickets' => $initialTickets,
        ],
        'initial_user_ids' => $initialUserIds,
        'contender_user_ids' => $contenderUserIds,
    ];
}

/**
 * @param  list<int>  $userIds
 * @return list<array<string, mixed>>
 */
function runOversellingWorkers(int $eventId, array $userIds, array $config): array
{
    $worker = __DIR__.'/registration_worker.php';
    $commands = [];

    foreach ($userIds as $userId) {
        $commands[] = [PHP_BINARY, $worker, (string) $eventId, (string) $userId];
    }

    $environment = concurrency_worker_environment($config);
    $environment['APP_CONFIG_CACHE'] = (string) getenv('APP_CONFIG_CACHE');

    return concurrency_run_workers($commands, $environment);
}

/**
 * @param  list<int>  $contenderUserIds
 * @param  list<array<string, mixed>>  $results
 * @return array{failures: list<string>, summary: array<string, mixed>, path: string}
 */
function verifyOversellingScenario(
    Event $event,
    array $initialState,
    array $contenderUserIds,
    array $results,
    array $config,
): array {
    $successes = [];
    $rejections = [];
    $unexpected = [];
    $persistedResults = [];

    foreach ($results as $result) {
        $workerIndex = (int) ($result['worker'] ?? -1);
        $userId = $contenderUserIds[$workerIndex] ?? null;
        $status = $result['status'] ?? null;
        $outcome = $result['result'] ?? 'ERROR';

        if ($userId === null) {
            $unexpected[] = 'Worker result has no matching contender account.';
        } elseif ($outcome === 'OK' && $status === RegistrationStatus::CONFIRMED->value) {
            $successes[] = $userId;
        } elseif ($outcome === 'REJECTED' && $status === 409) {
            $rejections[] = $userId;
        } else {
            $unexpected[] = sprintf('Worker %d returned %s (%s).', $workerIndex, $outcome, (string) $status);
        }

        $persistedResults[] = [
            'worker' => $workerIndex,
            'user_id' => $userId,
            'result' => $outcome,
            'status' => $status,
            'started_at' => $result['started_at'] ?? null,
            'finished_at' => $result['finished_at'] ?? null,
        ];
    }

    $event->refresh();
    $registrationCount = Registration::query()->where('event_id', $event->id)->count();
    $confirmedCount = Registration::query()
        ->where('event_id', $event->id)
        ->where('status', RegistrationStatus::CONFIRMED->value)
        ->count();
    $ticketCount = Ticket::query()
        ->whereHas('registration', fn ($query) => $query->where('event_id', $event->id))
        ->count();
    $activeTicketCount = Ticket::query()
        ->where('status', TicketStatus::ACTIVE->value)
        ->whereHas('registration', fn ($query) => $query->where('event_id', $event->id))
        ->count();
    $paymentCount = DB::table('payments')
        ->join('registrations', 'payments.registration_id', '=', 'registrations.id')
        ->where('registrations.event_id', $event->id)
        ->count();
    $participantCount = DB::table('registrations')
        ->where('event_id', $event->id)
        ->distinct()
        ->count('user_id');
    $duplicateRegistrationGroups = DB::table('registrations')
        ->select('event_id', 'user_id')
        ->where('event_id', $event->id)
        ->groupBy('event_id', 'user_id')
        ->havingRaw('COUNT(*) > 1')
        ->count();
    $rejectedRegistrationCount = DB::table('registrations')
        ->where('event_id', $event->id)
        ->whereIn('user_id', $rejections)
        ->count();
    $rejectedRegistrationIds = DB::table('registrations')
        ->where('event_id', $event->id)
        ->whereIn('user_id', $rejections)
        ->pluck('id');
    $rejectedTicketCount = DB::table('tickets')
        ->whereIn('registration_id', $rejectedRegistrationIds)
        ->count();
    $rejectedPaymentCount = DB::table('payments')
        ->whereIn('registration_id', $rejectedRegistrationIds)
        ->count();
    $orphanedRegistrations = DB::table('registrations')
        ->leftJoin('users', 'registrations.user_id', '=', 'users.id')
        ->leftJoin('events', 'registrations.event_id', '=', 'events.id')
        ->where(function ($query): void {
            $query->whereNull('users.id')->orWhereNull('events.id');
        })
        ->count();
    $orphanedTickets = DB::table('tickets')
        ->leftJoin('registrations', 'tickets.registration_id', '=', 'registrations.id')
        ->whereNull('registrations.id')
        ->count();
    $orphanedPayments = DB::table('payments')
        ->leftJoin('registrations', 'payments.registration_id', '=', 'registrations.id')
        ->whereNull('registrations.id')
        ->count();
    $databaseEngine = DB::table('information_schema.TABLES')
        ->where('TABLE_SCHEMA', $config['database'])
        ->where('TABLE_NAME', 'events')
        ->value('ENGINE');
    $mysqlVersion = DB::selectOne('SELECT VERSION() AS version')->version;

    $workerStart = $results === []
        ? null
        : min(array_map(static fn (array $result): float => (float) ($result['started_at'] ?? INF), $results));
    $workerFinish = $results === []
        ? null
        : max(array_map(static fn (array $result): float => (float) ($result['finished_at'] ?? 0), $results));
    $workerWindowSeconds = $workerStart === null || $workerFinish === null
        ? null
        : round($workerFinish - $workerStart, 4);

    $summary = [
        'scenario' => 'capacity-100-initially-sold-95-then-100-concurrent-requests',
        'database' => $config['database'],
        'mysql_version' => $mysqlVersion,
        'events_engine' => $databaseEngine,
        'created_at_utc' => gmdate(DATE_ATOM),
        'expected' => [
            'attempts' => OVERSELLING_ATTEMPTS,
            'initial_sold' => OVERSELLING_INITIAL_SOLD,
            'remaining_before_requests' => 5,
            'successes' => 5,
            'http_409_rejections' => 95,
        ],
        'initial' => $initialState,
        'actual' => [
            'request_results' => count($results),
            'successes' => count($successes),
            'http_409_rejections' => count($rejections),
            'unexpected_results' => count($unexpected),
            'capacity' => $event->capacity,
            'sold_count' => $event->sold_count,
            'reserved_count' => $event->reserved_count,
            'remaining' => $event->availableQuota(),
            'registrations' => $registrationCount,
            'confirmed_registrations' => $confirmedCount,
            'distinct_participants' => $participantCount,
            'tickets' => $ticketCount,
            'active_tickets' => $activeTicketCount,
            'payments' => $paymentCount,
            'duplicate_registration_groups' => $duplicateRegistrationGroups,
            'rejected_user_registration_rows' => $rejectedRegistrationCount,
            'rejected_user_ticket_rows' => $rejectedTicketCount,
            'rejected_user_payment_rows' => $rejectedPaymentCount,
            'orphaned_registration_rows' => $orphanedRegistrations,
            'orphaned_ticket_rows' => $orphanedTickets,
            'orphaned_payment_rows' => $orphanedPayments,
            'worker_window_seconds' => $workerWindowSeconds,
        ],
        'request_results' => $persistedResults,
    ];

    $path = persistOversellingResults($summary);
    $failures = [];

    if ($databaseEngine !== 'InnoDB') {
        $failures[] = "Expected MySQL InnoDB for events, got {$databaseEngine}.";
    }
    if (count($results) !== OVERSELLING_ATTEMPTS) {
        $failures[] = 'Expected exactly 100 worker results.';
    }
    if (count(array_unique(array_column($persistedResults, 'worker'))) !== OVERSELLING_ATTEMPTS) {
        $failures[] = 'Worker results did not contain 100 unique worker indexes.';
    }
    if (count(array_unique($contenderUserIds)) !== OVERSELLING_ATTEMPTS) {
        $failures[] = 'The 100 contenders were not distinct user accounts.';
    }
    if (count($successes) !== 5 || count(array_unique($successes)) !== 5) {
        $failures[] = 'Expected exactly 5 distinct successful registrations.';
    }
    if (count($rejections) !== 95 || count(array_unique($rejections)) !== 95) {
        $failures[] = 'Expected exactly 95 distinct HTTP 409 rejections.';
    }
    if ($unexpected !== []) {
        $failures[] = implode(' ', array_slice($unexpected, 0, 5));
    }
    if (
        $event->capacity !== OVERSELLING_CAPACITY
        || $event->sold_count !== OVERSELLING_CAPACITY
        || $event->reserved_count !== 0
        || $event->availableQuota() !== 0
    ) {
        $failures[] = 'Final inventory does not equal 100 sold, 0 reserved, and 0 available.';
    }
    if (
        $registrationCount !== OVERSELLING_CAPACITY
        || $confirmedCount !== OVERSELLING_CAPACITY
        || $participantCount !== OVERSELLING_CAPACITY
        || $ticketCount !== OVERSELLING_CAPACITY
        || $activeTicketCount !== OVERSELLING_CAPACITY
        || $paymentCount !== 0
    ) {
        $failures[] = 'Registration, participant, ticket, or payment counts do not match the final state.';
    }
    if (
        $duplicateRegistrationGroups !== 0
        || $rejectedRegistrationCount !== 0
        || $rejectedTicketCount !== 0
        || $rejectedPaymentCount !== 0
        || $orphanedRegistrations !== 0
        || $orphanedTickets !== 0
        || $orphanedPayments !== 0
    ) {
        $failures[] = 'Duplicate, rejected-user partial, or orphan records were found.';
    }
    if ($event->sold_count < 0 || $event->reserved_count < 0 || $event->sold_count + $event->reserved_count > $event->capacity) {
        $failures[] = 'A negative inventory counter or overselling condition was found.';
    }
    if (count($rejections) === 95 && count($successes) === 5 && $rejectedRegistrationCount !== 0) {
        $failures[] = 'At least one rejected user has a registration row.';
    }

    printf(
        "Attempts: %d | Success: %d | HTTP 409 rejected: %d | Unexpected: %d\n",
        count($results),
        count($successes),
        count($rejections),
        count($unexpected),
    );
    printf(
        "Final event: capacity=%d sold=%d reserved=%d available=%d | registrations=%d participants=%d tickets=%d payments=%d\n",
        $event->capacity,
        $event->sold_count,
        $event->reserved_count,
        $event->availableQuota(),
        $registrationCount,
        $participantCount,
        $ticketCount,
        $paymentCount,
    );
    printf("Worker window: %s seconds | MySQL %s (%s)\n", (string) $workerWindowSeconds, $mysqlVersion, $databaseEngine);
    printf("Per-request results saved to: %s\n", $path);

    return ['failures' => $failures, 'summary' => $summary, 'path' => $path];
}

/**
 * @param  array<string, mixed>  $summary
 */
function persistOversellingResults(array $summary): string
{
    $directory = dirname(__DIR__, 2)
        .DIRECTORY_SEPARATOR.'storage'
        .DIRECTORY_SEPARATOR.'app'
        .DIRECTORY_SEPARATOR.'concurrency';

    if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
        throw new RuntimeException('Unable to create the local concurrency-results directory.');
    }

    $filename = 'overselling-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4)).'.json';
    $path = $directory.DIRECTORY_SEPARATOR.$filename;
    $temporaryPath = tempnam($directory, '.overselling-');

    if ($temporaryPath === false) {
        throw new RuntimeException('Unable to allocate a temporary results file.');
    }

    try {
        $json = json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR).PHP_EOL;

        if (file_put_contents($temporaryPath, $json, LOCK_EX) === false) {
            throw new RuntimeException('Unable to write the per-request concurrency results.');
        }

        if (! rename($temporaryPath, $path)) {
            throw new RuntimeException('Unable to persist the per-request concurrency results.');
        }
    } finally {
        if (is_file($temporaryPath)) {
            unlink($temporaryPath);
        }
    }

    return realpath($path) ?: $path;
}

$failures = [];
$resultPath = null;

try {
    [
        'event' => $event,
        'initial_state' => $initialState,
        'contender_user_ids' => $contenderUserIds,
    ] = prepareOversellingScenario();

    echo 'All 100 worker processes will wait at the shared start barrier before release...'."\n";
    $wallStart = microtime(true);
    $results = runOversellingWorkers($event->id, $contenderUserIds, $config);
    printf("Elapsed wall time: %.2fs\n", microtime(true) - $wallStart);

    $verification = verifyOversellingScenario(
        $event,
        $initialState,
        $contenderUserIds,
        $results,
        $config,
    );
    $failures = $verification['failures'];
    $resultPath = $verification['path'];
} catch (Throwable $exception) {
    $failures[] = $exception::class.': '.$exception->getMessage();
}

DB::disconnect();
concurrency_drop_database($config);

try {
    $checkPdo = concurrency_admin_connection($config);
    $statement = $checkPdo->prepare(
        'SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?',
    );
    $statement->execute([$config['database']]);
    $databaseStillExists = $statement->fetchColumn() !== false;
    $checkPdo = null;

    if ($databaseStillExists) {
        $failures[] = 'The isolated concurrency database still exists after cleanup.';
    } else {
        $databaseCreated = false;
    }
} catch (Throwable $exception) {
    $failures[] = 'Could not verify temporary database cleanup: '.$exception->getMessage();
}

if ($failures !== []) {
    fwrite(STDERR, "\nFAIL\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, " - {$failure}\n");
    }
    if ($resultPath !== null) {
        fwrite(STDERR, "Per-request results: {$resultPath}\n");
    }
    exit(1);
}

echo "\nPASS: 100 distinct requests competed for the final 5 tickets with no overselling.\n";
