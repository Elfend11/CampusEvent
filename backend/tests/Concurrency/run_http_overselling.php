<?php

/**
 * Sends 100 authenticated HTTP registration requests concurrently against the
 * last five tickets using a pool of local Laravel PHP servers.
 *
 * Run with:
 *   php tests/Concurrency/run_http_overselling.php
 */

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Organization;
use App\Models\User;
use App\Models\UserRoleAssignment;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require __DIR__.'/support/concurrency.php';

const HTTP_OVERSELLING_ATTEMPTS = 100;
const HTTP_OVERSELLING_CAPACITY = 100;
const HTTP_OVERSELLING_INITIAL_SOLD = 95;
const HTTP_OVERSELLING_SERVER_WORKERS = 16;

/**
 * @param  array{host: string, port: string, username: string, password: string, database: string}  $config
 */
function createHttpOversellingDatabase(array $config): PDO
{
    if (! preg_match('/\Acampusevent_http_test_[a-z0-9_]{10,60}\z/', $config['database'])) {
        throw new RuntimeException('Refusing to create a database outside the HTTP-test allowlist.');
    }

    $pdo = concurrency_admin_connection($config);
    $statement = $pdo->prepare(
        'SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?',
    );
    $statement->execute([$config['database']]);

    if ($statement->fetchColumn() !== false) {
        throw new RuntimeException('Refusing to use an existing HTTP-test database.');
    }

    $pdo->exec(sprintf(
        'CREATE DATABASE `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
        $config['database'],
    ));
    $GLOBALS['campusevent_http_test_created'][$config['database']] = true;

    return $pdo;
}

/**
 * Drop only a database created by this runner and verify that it no longer exists.
 *
 * @param  array{host: string, port: string, username: string, password: string, database: string}  $config
 */
function dropHttpOversellingDatabase(array $config): bool
{
    if (
        ! preg_match('/\Acampusevent_http_test_[a-z0-9_]{10,60}\z/', $config['database'])
        || empty($GLOBALS['campusevent_http_test_created'][$config['database']])
    ) {
        throw new RuntimeException('Refusing to drop a database this runner did not create.');
    }

    $pdo = concurrency_admin_connection($config);
    $statement = $pdo->prepare(
        'SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?',
    );
    $statement->execute([$config['database']]);

    if ($statement->fetchColumn() !== false) {
        $pdo->exec('DROP DATABASE `'.$config['database'].'`');
    }

    $statement->execute([$config['database']]);
    $databaseStillExists = $statement->fetchColumn() !== false;
    $pdo = null;

    if ($databaseStillExists) {
        throw new RuntimeException('The isolated HTTP-test database still exists after cleanup.');
    }

    unset($GLOBALS['campusevent_http_test_created'][$config['database']]);

    return true;
}

/**
 * Select a currently unused loopback port.
 */
function availableHttpOversellingPort(): int
{
    $socket = stream_socket_server('tcp://127.0.0.1:0', $errorCode, $errorMessage);

    if ($socket === false) {
        throw new RuntimeException("Unable to allocate a local HTTP port: {$errorMessage} ({$errorCode}).");
    }

    $address = stream_socket_get_name($socket, false);
    fclose($socket);

    if (! is_string($address) || ! str_contains($address, ':')) {
        throw new RuntimeException('Unable to determine the allocated local HTTP port.');
    }

    return (int) substr($address, strrpos($address, ':') + 1);
}

/**
 * @param  array<string, string>  $environment
 * @param  list<array{process: resource, port: int, log_path: string}>  $servers
 */
function startHttpOversellingServers(
    string $temporaryDirectory,
    array $environment,
    array &$servers,
): void {
    $backendPath = dirname(__DIR__, 2);
    $nullDevice = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';

    for ($number = 1; $number <= HTTP_OVERSELLING_SERVER_WORKERS; $number++) {
        $port = availableHttpOversellingPort();
        $logPath = $temporaryDirectory.DIRECTORY_SEPARATOR.sprintf('server-%02d.log', $number);
        $command = [
            PHP_BINARY,
            '-S',
            "127.0.0.1:{$port}",
            '-t',
            $backendPath.DIRECTORY_SEPARATOR.'public',
            $backendPath.DIRECTORY_SEPARATOR.'public'.DIRECTORY_SEPARATOR.'index.php',
        ];
        $descriptors = [
            0 => ['file', $nullDevice, 'r'],
            1 => ['file', $logPath, 'a'],
            2 => ['file', $logPath, 'a'],
        ];
        $process = proc_open(
            $command,
            $descriptors,
            $pipes,
            $backendPath,
            $environment,
            ['bypass_shell' => true],
        );

        if (! is_resource($process)) {
            throw new RuntimeException("Unable to start local Laravel HTTP server {$number}.");
        }

        $servers[] = [
            'process' => $process,
            'port' => $port,
            'log_path' => $logPath,
        ];
    }
}

/**
 * @param  array{process: resource, port: int, log_path: string}  $server
 */
function httpOversellingServerReady(array $server): bool
{
    $handle = curl_init("http://127.0.0.1:{$server['port']}/api/v1/health");
    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT_MS => 250,
        CURLOPT_TIMEOUT_MS => 1000,
        CURLOPT_PROXY => '',
    ]);

    $response = curl_exec($handle);
    $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
    curl_close($handle);

    if ($status !== 200 || ! is_string($response)) {
        return false;
    }

    $decoded = json_decode($response, true);

    return is_array($decoded) && ($decoded['status'] ?? null) === 'ok';
}

/**
 * @param  list<array{process: resource, port: int, log_path: string}>  $servers
 */
function waitForHttpOversellingServers(array $servers): void
{
    $pending = array_fill_keys(array_keys($servers), true);
    $deadline = microtime(true) + 90;

    while ($pending !== []) {
        foreach (array_keys($pending) as $index) {
            $server = $servers[$index];
            $state = proc_get_status($server['process']);

            if (! $state['running']) {
                $log = is_file($server['log_path'])
                    ? trim((string) file_get_contents($server['log_path']))
                    : '(server produced no log)';
                throw new RuntimeException(
                    "HTTP server on port {$server['port']} exited during startup: {$log}",
                );
            }

            if (httpOversellingServerReady($server)) {
                unset($pending[$index]);
            }
        }

        if (microtime(true) >= $deadline) {
            throw new RuntimeException(
                'Timed out waiting for all local Laravel HTTP servers to become ready.',
            );
        }

        if ($pending !== []) {
            usleep(200_000);
        }
    }
}

/**
 * @return array{
 *   event_id: int,
 *   initial: array<string, int>,
 *   contenders: list<array{user_id: int, email: string, token: string}>
 * }
 */
function prepareHttpOversellingScenario(string $runId): array
{
    $migrationExitCode = Artisan::call('migrate', ['--force' => true]);

    if ($migrationExitCode !== 0) {
        throw new RuntimeException(
            'Isolated HTTP-test database migration failed: '.trim(Artisan::output()),
        );
    }

    $organization = Organization::query()->create([
        'name' => 'HTTP Overselling Test Organization',
        'type' => 'Community',
        'status' => Organization::STATUS_ACTIVE,
    ]);

    $now = now('Asia/Makassar');
    $event = Event::query()->create([
        'organization_id' => $organization->id,
        'title' => 'Concurrent HTTP Requests for the Last Five Tickets',
        'description' => 'Disposable fixture for the isolated HTTP concurrency test.',
        'location' => 'Test Hall',
        'category' => 'Concurrency Test',
        'registration_start' => $now->copy()->subHour(),
        'registration_end' => $now->copy()->addHour(),
        'event_start' => $now->copy()->addDay(),
        'event_end' => $now->copy()->addDay()->addHours(2),
        'capacity' => HTTP_OVERSELLING_CAPACITY,
        'reserved_count' => 0,
        'sold_count' => HTTP_OVERSELLING_INITIAL_SOLD,
        'ticket_price' => 0,
        'status' => EventStatus::PUBLISHED,
    ]);

    $timestamp = now();
    $passwordHash = password_hash(
        'http-overselling-test-only',
        PASSWORD_BCRYPT,
        ['cost' => 4],
    );
    $initialUserIds = [];
    $contenders = [];

    for ($number = 1; $number <= HTTP_OVERSELLING_INITIAL_SOLD + HTTP_OVERSELLING_ATTEMPTS; $number++) {
        $email = sprintf('http-overselling-%s-%03d@campusevent.test', $runId, $number);
        $userId = DB::table('users')->insertGetId([
            'name' => sprintf('HTTP Overselling Student %03d', $number),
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

        if ($number <= HTTP_OVERSELLING_INITIAL_SOLD) {
            $initialUserIds[] = $userId;
            $registrationId = DB::table('registrations')->insertGetId([
                'user_id' => $userId,
                'event_id' => $event->id,
                'status' => RegistrationStatus::CONFIRMED->value,
                'expires_at' => null,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);

            DB::table('tickets')->insert([
                'registration_id' => $registrationId,
                'ticket_code' => (string) Str::uuid(),
                'token_hash' => hash('sha256', random_bytes(64)),
                'status' => TicketStatus::ACTIVE->value,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);

            continue;
        }

        $user = User::query()->findOrFail($userId);
        $token = $user->createToken('http-overselling-'.$number)->plainTextToken;
        $contenders[] = [
            'user_id' => $userId,
            'email' => $email,
            'token' => $token,
        ];
    }

    $event->refresh();
    $initialRegistrations = DB::table('registrations')->where('event_id', $event->id)->count();
    $initialTickets = DB::table('tickets')
        ->join('registrations', 'tickets.registration_id', '=', 'registrations.id')
        ->where('registrations.event_id', $event->id)
        ->count();

    if (
        $event->capacity !== HTTP_OVERSELLING_CAPACITY
        || $event->sold_count !== HTTP_OVERSELLING_INITIAL_SOLD
        || $event->reserved_count !== 0
        || $event->availableQuota() !== 5
        || $initialRegistrations !== HTTP_OVERSELLING_INITIAL_SOLD
        || $initialTickets !== HTTP_OVERSELLING_INITIAL_SOLD
        || count($contenders) !== HTTP_OVERSELLING_ATTEMPTS
        || count(array_unique(array_column($contenders, 'user_id'))) !== HTTP_OVERSELLING_ATTEMPTS
    ) {
        throw new RuntimeException('The HTTP scenario did not reach exactly 95 sold and 5 available tickets.');
    }

    return [
        'event_id' => $event->id,
        'initial' => [
            'capacity' => $event->capacity,
            'sold_count' => $event->sold_count,
            'reserved_count' => $event->reserved_count,
            'available' => $event->availableQuota(),
            'registrations' => $initialRegistrations,
            'tickets' => $initialTickets,
            'initial_user_ids' => count($initialUserIds),
            'distinct_contenders' => count($contenders),
        ],
        'contenders' => $contenders,
    ];
}

/**
 * Prepare all handles before the first multi-exec call releases them together.
 *
 * @param  list<array{process: resource, port: int, log_path: string}>  $servers
 * @param  list<array{user_id: int, email: string, token: string}>  $contenders
 * @return array{released_at: string, duration_seconds: float, results: list<array<string, mixed>>}
 */
function sendHttpOversellingRequests(int $eventId, array $contenders, array $servers): array
{
    $multiHandle = curl_multi_init();
    $handles = [];

    if (defined('CURLMOPT_MAX_TOTAL_CONNECTIONS')) {
        $optionResult = curl_multi_setopt(
            $multiHandle,
            CURLMOPT_MAX_TOTAL_CONNECTIONS,
            HTTP_OVERSELLING_ATTEMPTS,
        );

        if ($optionResult === false) {
            throw new RuntimeException('Unable to configure the parallel HTTP connection limit.');
        }
    }

    foreach ($contenders as $index => $contender) {
        $server = $servers[$index % count($servers)];
        $handle = curl_init("http://127.0.0.1:{$server['port']}/api/v1/registrations");
        $payload = json_encode(['event_id' => $eventId], JSON_THROW_ON_ERROR);

        curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Content-Type: application/json',
                'Authorization: Bearer '.$contender['token'],
                'X-Requested-With: XMLHttpRequest',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 120,
            CURLOPT_NOSIGNAL => true,
            CURLOPT_PROXY => '',
        ]);

        $addResult = curl_multi_add_handle($multiHandle, $handle);

        if ($addResult !== CURLM_OK) {
            throw new RuntimeException("Unable to queue HTTP request {$index}.");
        }

        $handles[] = [
            'handle' => $handle,
            'worker' => $index + 1,
            'user_id' => $contender['user_id'],
            'email' => $contender['email'],
            'server_port' => $server['port'],
        ];
    }

    if (count($handles) !== HTTP_OVERSELLING_ATTEMPTS) {
        throw new RuntimeException('The HTTP start barrier did not collect exactly 100 requests.');
    }

    $releasedAt = gmdate(DATE_ATOM);
    $startedAt = microtime(true);
    $running = null;

    do {
        do {
            $multiResult = curl_multi_exec($multiHandle, $running);
        } while ($multiResult === CURLM_CALL_MULTI_PERFORM);

        if ($multiResult !== CURLM_OK) {
            throw new RuntimeException('Parallel HTTP transport failed: '.curl_multi_strerror($multiResult));
        }

        if ($running > 0) {
            $selected = curl_multi_select($multiHandle, 0.5);

            if ($selected === -1) {
                usleep(5_000);
            }
        }
    } while ($running > 0);

    $results = [];

    foreach ($handles as $entry) {
        $handle = $entry['handle'];
        $body = curl_multi_getcontent($handle);
        $curlErrorNumber = curl_errno($handle);
        $curlError = curl_error($handle);
        $httpStatus = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $durationMs = round((float) curl_getinfo($handle, CURLINFO_TOTAL_TIME) * 1000, 3);
        $decoded = is_string($body) ? json_decode($body, true) : null;
        $message = is_array($decoded) && is_string($decoded['message'] ?? null)
            ? $decoded['message']
            : null;
        $registration = is_array($decoded) && is_array($decoded['data'] ?? null)
            ? $decoded['data']
            : [];
        $result = 'UNEXPECTED_HTTP';

        if ($curlErrorNumber !== 0) {
            $result = 'CONNECTION_FAILURE';
        } elseif (in_array($httpStatus, [200, 201], true)) {
            $result = 'SUCCESS';
        } elseif (
            $httpStatus === 409
            && is_string($message)
            && preg_match('/kuota|habis/i', $message) === 1
        ) {
            $result = 'QUOTA_REJECTED';
        }

        $results[] = [
            'worker' => $entry['worker'],
            'user_id' => $entry['user_id'],
            'email' => $entry['email'],
            'server_port' => $entry['server_port'],
            'http_status' => $httpStatus,
            'result' => $result,
            'response_time_ms' => $durationMs,
            'registration_id' => $registration['id'] ?? null,
            'registration_status' => $registration['status'] ?? null,
            'ticket_id' => $registration['ticket']['id'] ?? null,
            'message' => $message,
            'connection_error' => $curlErrorNumber === 0 ? null : [
                'code' => $curlErrorNumber,
                'message' => $curlError,
            ],
        ];

        curl_multi_remove_handle($multiHandle, $handle);
        curl_close($handle);
    }

    curl_multi_close($multiHandle);

    return [
        'released_at' => $releasedAt,
        'duration_seconds' => round(microtime(true) - $startedAt, 4),
        'results' => $results,
    ];
}

/**
 * @param  list<array<string, mixed>>  $results
 * @param  list<array{user_id: int, email: string, token: string}>  $contenders
 * @return array{failures: list<string>, metrics: array<string, mixed>, final_state: array<string, mixed>}
 */
function verifyHttpOversellingResults(
    int $eventId,
    array $results,
    array $contenders,
    string $database,
): array {
    $successes = array_values(array_filter(
        $results,
        fn (array $result) => $result['result'] === 'SUCCESS',
    ));
    $rejections = array_values(array_filter(
        $results,
        fn (array $result) => $result['result'] === 'QUOTA_REJECTED',
    ));
    $connectionFailures = array_values(array_filter(
        $results,
        fn (array $result) => $result['result'] === 'CONNECTION_FAILURE',
    ));
    $unexpected = array_values(array_filter(
        $results,
        fn (array $result) => $result['result'] === 'UNEXPECTED_HTTP',
    ));
    $event = Event::query()->findOrFail($eventId);
    $registrationCount = DB::table('registrations')->where('event_id', $eventId)->count();
    $activeRegistrationCount = DB::table('registrations')
        ->where('event_id', $eventId)
        ->where('status', RegistrationStatus::CONFIRMED->value)
        ->count();
    $participantCount = DB::table('registrations')
        ->where('event_id', $eventId)
        ->distinct()
        ->count('user_id');
    $ticketCount = DB::table('tickets')
        ->join('registrations', 'tickets.registration_id', '=', 'registrations.id')
        ->where('registrations.event_id', $eventId)
        ->count();
    $activeTicketCount = DB::table('tickets')
        ->join('registrations', 'tickets.registration_id', '=', 'registrations.id')
        ->where('registrations.event_id', $eventId)
        ->where('tickets.status', TicketStatus::ACTIVE->value)
        ->count();
    $paymentCount = DB::table('payments')
        ->join('registrations', 'payments.registration_id', '=', 'registrations.id')
        ->where('registrations.event_id', $eventId)
        ->count();
    $duplicateGroups = DB::table('registrations')
        ->select('event_id', 'user_id')
        ->where('event_id', $eventId)
        ->groupBy('event_id', 'user_id')
        ->havingRaw('COUNT(*) > 1')
        ->count();
    $rejectedUserIds = array_column($rejections, 'user_id');
    $rejectedRegistrationCount = $rejectedUserIds === []
        ? 0
        : DB::table('registrations')
            ->where('event_id', $eventId)
            ->whereIn('user_id', $rejectedUserIds)
            ->count();
    $orphanedRegistrations = DB::table('registrations')
        ->leftJoin('users', 'registrations.user_id', '=', 'users.id')
        ->leftJoin('events', 'registrations.event_id', '=', 'events.id')
        ->where('registrations.event_id', $eventId)
        ->where(fn ($query) => $query->whereNull('users.id')->orWhereNull('events.id'))
        ->count();
    $orphanedTickets = DB::table('tickets')
        ->leftJoin('registrations', 'tickets.registration_id', '=', 'registrations.id')
        ->whereNull('registrations.id')
        ->count();
    $orphanedPayments = DB::table('payments')
        ->leftJoin('registrations', 'payments.registration_id', '=', 'registrations.id')
        ->whereNull('registrations.id')
        ->count();
    $engine = DB::table('information_schema.TABLES')
        ->where('TABLE_SCHEMA', $database)
        ->where('TABLE_NAME', 'events')
        ->value('ENGINE');

    $metrics = [
        'http_requests_sent' => count($results),
        'http_200_201_successes' => count($successes),
        'http_409_quota_rejections' => count($rejections),
        'unexpected_http_responses' => count($unexpected),
        'connection_failures' => count($connectionFailures),
    ];
    $finalState = [
        'database_engine' => $engine,
        'capacity' => $event->capacity,
        'sold_count' => $event->sold_count,
        'reserved_count' => $event->reserved_count,
        'available' => $event->availableQuota(),
        'registrations' => $registrationCount,
        'active_registrations' => $activeRegistrationCount,
        'unique_participants' => $participantCount,
        'tickets' => $ticketCount,
        'active_tickets' => $activeTicketCount,
        'payments' => $paymentCount,
        'duplicate_registration_groups' => $duplicateGroups,
        'rejected_user_registration_rows' => $rejectedRegistrationCount,
        'orphaned_registrations' => $orphanedRegistrations,
        'orphaned_tickets' => $orphanedTickets,
        'orphaned_payments' => $orphanedPayments,
    ];
    $failures = [];

    if (count($results) !== HTTP_OVERSELLING_ATTEMPTS) {
        $failures[] = 'Expected exactly 100 HTTP responses.';
    }
    if (
        count(array_unique(array_column($results, 'worker'))) !== HTTP_OVERSELLING_ATTEMPTS
        || count(array_unique(array_column($results, 'user_id'))) !== HTTP_OVERSELLING_ATTEMPTS
        || count($contenders) !== HTTP_OVERSELLING_ATTEMPTS
    ) {
        $failures[] = 'Expected 100 distinct HTTP attempts from 100 distinct student accounts.';
    }
    if (count($successes) !== 5) {
        $failures[] = 'Expected exactly 5 HTTP 200/201 registration successes.';
    }
    if (count($rejections) !== 95) {
        $failures[] = 'Expected exactly 95 quota-related HTTP 409 rejections.';
    }
    if ($unexpected !== []) {
        $failures[] = 'Unexpected HTTP responses were received.';
    }
    if ($connectionFailures !== []) {
        $failures[] = 'One or more HTTP requests failed to connect or timed out.';
    }
    if (
        $engine !== 'InnoDB'
        || $event->capacity !== HTTP_OVERSELLING_CAPACITY
        || $event->sold_count !== HTTP_OVERSELLING_CAPACITY
        || $event->reserved_count !== 0
        || $event->availableQuota() !== 0
    ) {
        $failures[] = 'Final inventory does not equal 100 sold, 0 reserved, and 0 available on InnoDB.';
    }
    if (
        $registrationCount !== HTTP_OVERSELLING_CAPACITY
        || $activeRegistrationCount !== HTTP_OVERSELLING_CAPACITY
        || $participantCount !== HTTP_OVERSELLING_CAPACITY
        || $ticketCount !== HTTP_OVERSELLING_CAPACITY
        || $activeTicketCount !== HTTP_OVERSELLING_CAPACITY
        || $paymentCount !== 0
    ) {
        $failures[] = 'Final registration, participant, ticket, or payment counts are inconsistent.';
    }
    if (
        $duplicateGroups !== 0
        || $rejectedRegistrationCount !== 0
        || $orphanedRegistrations !== 0
        || $orphanedTickets !== 0
        || $orphanedPayments !== 0
    ) {
        $failures[] = 'Duplicate, rejected-user partial, or orphan records were found.';
    }

    return [
        'failures' => $failures,
        'metrics' => $metrics,
        'final_state' => $finalState,
    ];
}

/**
 * @param  list<array{process: resource, port: int, log_path: string}>  $servers
 * @return list<string>
 */
function stopHttpOversellingServers(array &$servers): array
{
    $failures = [];

    foreach (array_reverse($servers) as $server) {
        $state = proc_get_status($server['process']);

        if ($state['running']) {
            proc_terminate($server['process']);
            $deadline = microtime(true) + 10;

            do {
                usleep(100_000);
                $state = proc_get_status($server['process']);
            } while ($state['running'] && microtime(true) < $deadline);
        }

        if ($state['running']) {
            $failures[] = "HTTP server on port {$server['port']} did not terminate.";
            proc_terminate($server['process'], 9);
        }

        proc_close($server['process']);

        if (httpOversellingServerReady($server)) {
            $failures[] = "HTTP server on port {$server['port']} still responds after shutdown.";
        }
    }

    $servers = [];

    return $failures;
}

/**
 * @param  array<string, mixed>  $report
 */
function persistHttpOversellingReport(array $report): string
{
    $directory = dirname(__DIR__, 2)
        .DIRECTORY_SEPARATOR.'storage'
        .DIRECTORY_SEPARATOR.'app'
        .DIRECTORY_SEPARATOR.'concurrency';

    if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
        throw new RuntimeException('Unable to create the local HTTP concurrency-results directory.');
    }

    $filename = 'http-overselling-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4)).'.json';
    $path = $directory.DIRECTORY_SEPARATOR.$filename;
    $temporaryPath = tempnam($directory, '.http-overselling-');

    if ($temporaryPath === false) {
        throw new RuntimeException('Unable to allocate a temporary HTTP results file.');
    }

    try {
        $json = json_encode(
            $report,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        ).PHP_EOL;

        if (file_put_contents($temporaryPath, $json, LOCK_EX) === false) {
            throw new RuntimeException('Unable to write the per-request HTTP results.');
        }

        if (! rename($temporaryPath, $path)) {
            throw new RuntimeException('Unable to persist the per-request HTTP results.');
        }
    } finally {
        if (is_file($temporaryPath)) {
            unlink($temporaryPath);
        }
    }

    return realpath($path) ?: $path;
}

$config = concurrency_guard();
$runId = date('Ymd_His').'_'.bin2hex(random_bytes(6));
$config['database'] = 'campusevent_http_test_'.$runId;

if (! preg_match('/\Acampusevent_http_test_[a-z0-9_]{10,60}\z/', $config['database'])) {
    throw new RuntimeException('Generated HTTP-test database name is not allow-listed.');
}

$temporaryDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'campusevent-http-overselling-'.bin2hex(random_bytes(8));

if (! mkdir($temporaryDirectory, 0700) && ! is_dir($temporaryDirectory)) {
    throw new RuntimeException('Unable to create a private temporary directory for HTTP servers.');
}

$isolatedConfigCache = $temporaryDirectory.DIRECTORY_SEPARATOR.'config.php';
$environment = concurrency_worker_environment($config);
$environment['APP_ENV'] = 'testing';
$environment['APP_CONFIG_CACHE'] = $isolatedConfigCache;
$environment['DB_URL'] = '';
$environment['CACHE_STORE'] = 'array';
$environment['SESSION_DRIVER'] = 'array';
$environment['MAIL_MAILER'] = 'array';
$environment['QUEUE_CONNECTION'] = 'sync';
$environment['APP_DEBUG'] = 'false';

foreach ([
    'APP_ENV',
    'APP_CONFIG_CACHE',
    'DB_CONNECTION',
    'DB_HOST',
    'DB_PORT',
    'DB_DATABASE',
    'DB_URL',
    'DB_USERNAME',
    'DB_PASSWORD',
    'CACHE_STORE',
    'SESSION_DRIVER',
    'MAIL_MAILER',
    'QUEUE_CONNECTION',
    'APP_DEBUG',
] as $environmentKey) {
    if (array_key_exists($environmentKey, $environment)) {
        putenv($environmentKey.'='.$environment[$environmentKey]);
        $_ENV[$environmentKey] = $environment[$environmentKey];
        $_SERVER[$environmentKey] = $environment[$environmentKey];
    }
}

$servers = [];
$report = [
    'scenario' => '100 authenticated HTTP registration requests for the last 5 tickets',
    'started_at_utc' => gmdate(DATE_ATOM),
    'database' => $config['database'],
    'server_worker_count' => HTTP_OVERSELLING_SERVER_WORKERS,
    'failures' => [],
];
$databaseCreated = false;

try {
    $adminPdo = createHttpOversellingDatabase($config);
    $databaseCreated = true;
    $adminPdo = null;

    require __DIR__.'/../../vendor/autoload.php';

    /** @var Application $app */
    $app = require __DIR__.'/../../bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();

    $scenario = prepareHttpOversellingScenario($runId);
    $report['event_id'] = $scenario['event_id'];
    $report['initial_state'] = $scenario['initial'];

    startHttpOversellingServers($temporaryDirectory, $environment, $servers);
    waitForHttpOversellingServers($servers);
    $httpRun = sendHttpOversellingRequests(
        $scenario['event_id'],
        $scenario['contenders'],
        $servers,
    );
    $report['released_at_utc'] = $httpRun['released_at'];
    $report['request_duration_seconds'] = $httpRun['duration_seconds'];
    $report['results'] = $httpRun['results'];

    $verification = verifyHttpOversellingResults(
        $scenario['event_id'],
        $httpRun['results'],
        $scenario['contenders'],
        $config['database'],
    );
    $report['metrics'] = $verification['metrics'];
    $report['final_state'] = $verification['final_state'];
    $report['failures'] = $verification['failures'];
} catch (Throwable $exception) {
    $report['failures'][] = $exception::class.': '.$exception->getMessage();
} finally {
    $serverCleanupFailures = stopHttpOversellingServers($servers);
    $report['server_cleanup_verified'] = $serverCleanupFailures === [];
    $report['failures'] = [...$report['failures'], ...$serverCleanupFailures];

    if (class_exists(DB::class)) {
        DB::disconnect();
    }

    if ($databaseCreated) {
        try {
            $report['database_cleanup_verified'] = dropHttpOversellingDatabase($config);
        } catch (Throwable $exception) {
            $report['database_cleanup_verified'] = false;
            $report['failures'][] = 'Database cleanup failed: '.$exception->getMessage();
        }
    } else {
        $report['database_cleanup_verified'] = false;
    }

    if (is_file($isolatedConfigCache)) {
        unlink($isolatedConfigCache);
    }

    foreach (scandir($temporaryDirectory) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }

        $path = $temporaryDirectory.DIRECTORY_SEPARATOR.$entry;

        if (is_file($path)) {
            unlink($path);
        }
    }

    if (is_dir($temporaryDirectory) && ! rmdir($temporaryDirectory)) {
        $report['failures'][] = 'Temporary HTTP-server files could not be fully removed.';
    }
}

$report['completed_at_utc'] = gmdate(DATE_ATOM);

try {
    $reportPath = persistHttpOversellingReport($report);
    $report['report_path'] = $reportPath;
} catch (Throwable $exception) {
    $report['failures'][] = 'Could not persist HTTP results: '.$exception->getMessage();
}

foreach ($report['results'] ?? [] as $result) {
    printf(
        "worker=%03d user=%d HTTP=%d result=%s response_ms=%.3f registration=%s\n",
        $result['worker'],
        $result['user_id'],
        $result['http_status'],
        $result['result'],
        $result['response_time_ms'],
        (string) ($result['registration_id'] ?? '-'),
    );
}

if (isset($report['metrics'])) {
    printf(
        "HTTP requests=%d success=%d quota_409=%d unexpected=%d connection_failures=%d\n",
        $report['metrics']['http_requests_sent'],
        $report['metrics']['http_200_201_successes'],
        $report['metrics']['http_409_quota_rejections'],
        $report['metrics']['unexpected_http_responses'],
        $report['metrics']['connection_failures'],
    );
    printf(
        "Final capacity=%d sold=%d reserved=%d available=%d active_registrations=%d unique_participants=%d active_tickets=%d\n",
        $report['final_state']['capacity'],
        $report['final_state']['sold_count'],
        $report['final_state']['reserved_count'],
        $report['final_state']['available'],
        $report['final_state']['active_registrations'],
        $report['final_state']['unique_participants'],
        $report['final_state']['active_tickets'],
    );
}

printf(
    "Database cleaned=%s | HTTP servers stopped=%s | Report=%s\n",
    ($report['database_cleanup_verified'] ?? false) ? 'yes' : 'no',
    ($report['server_cleanup_verified'] ?? false) ? 'yes' : 'no',
    $report['report_path'] ?? '(not saved)',
);

if ($report['failures'] !== []) {
    fwrite(STDERR, "\nFAIL\n");

    foreach ($report['failures'] as $failure) {
        fwrite(STDERR, " - {$failure}\n");
    }

    exit(1);
}

echo "\nPASS: the Laravel HTTP API accepted exactly five registrations and rejected the remaining 95.\n";
