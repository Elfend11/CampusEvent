<?php

/**
 * Shared safety and rendezvous helpers for the concurrency runners.
 *
 * These scripts create a brand-new, uniquely named test database, run real OS
 * worker processes, and drop only that exact database. They never reuse or drop
 * a development/production database and never issue DROP DATABASE IF EXISTS.
 */

/**
 * Read a value from the process environment, falling back to backend/.env.
 *
 * The fallback exists because the guard runs before Laravel boots. It never
 * uses the .env database name for the test database itself.
 */
function concurrency_env_value(string $key, string $default): string
{
    $value = getenv($key);

    if ($value !== false && $value !== '') {
        return $value;
    }

    static $dotenv = null;

    if ($dotenv === null) {
        $dotenv = [];
        $path = dirname(__DIR__, 3).DIRECTORY_SEPARATOR.'.env';

        if (is_file($path)) {
            foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                $line = trim($line);

                if ($line === '' || str_starts_with($line, '#') || ! str_contains($line, '=')) {
                    continue;
                }

                [$name, $raw] = explode('=', $line, 2);
                $name = trim($name);
                $raw = trim($raw);

                if (strlen($raw) >= 2 && (
                    ($raw[0] === '"' && str_ends_with($raw, '"'))
                    || ($raw[0] === "'" && str_ends_with($raw, "'"))
                )) {
                    $raw = substr($raw, 1, -1);
                }

                $dotenv[$name] = $raw;
            }
        }
    }

    return $dotenv[$key] ?? $default;
}

/**
 * Validate the environment and build a unique, allow-listed test database name.
 *
 * @return array{host: string, port: string, username: string, password: string, database: string}
 */
function concurrency_guard(): array
{
    $appEnv = concurrency_env_value('APP_ENV', 'production');

    if (! in_array($appEnv, ['local', 'testing', 'ci'], true)) {
        concurrency_fail('Refusing to run: APP_ENV must be local, testing, or ci (got '.$appEnv.').');
    }

    $connection = concurrency_env_value('DB_CONNECTION', 'mysql');

    if ($connection !== 'mysql') {
        concurrency_fail('Refusing to run: only the mysql connection is supported for concurrency tests.');
    }

    $host = concurrency_env_value('DB_HOST', '127.0.0.1');

    if (! in_array($host, ['127.0.0.1', 'localhost', '::1', 'mysql'], true)) {
        concurrency_fail('Refusing to run: DB_HOST must be a loopback/CI service host, got '.$host.'.');
    }

    $port = concurrency_env_value('DB_PORT', '3306');
    $username = concurrency_env_value('DB_USERNAME', 'root');
    $password = concurrency_env_value('DB_PASSWORD', '');

    $database = 'campusevent_test_'.date('Ymd_His').'_'.bin2hex(random_bytes(6));

    if (! preg_match('/\Acampusevent_test_[a-z0-9_]{10,60}\z/', $database)) {
        concurrency_fail('Generated concurrency database name is not allow-listed.');
    }

    foreach (['campusevent', 'campusevent_test', 'mysql', 'information_schema', 'performance_schema', 'sys'] as $forbidden) {
        if (strcasecmp($database, $forbidden) === 0) {
            concurrency_fail('Refusing to use a protected database name: '.$database);
        }
    }

    return [
        'host' => $host,
        'port' => $port,
        'username' => $username,
        'password' => $password,
        'database' => $database,
    ];
}

/**
 * Create the unique test database. Refuses to continue if it already exists.
 *
 * @param  array{host: string, port: string, username: string, password: string, database: string}  $config
 */
function concurrency_create_database(array $config): PDO
{
    $pdo = concurrency_admin_connection($config);

    $statement = $pdo->prepare(
        'SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?'
    );
    $statement->execute([$config['database']]);

    if ($statement->fetchColumn() !== false) {
        concurrency_fail('Refusing to use an existing database: '.$config['database']);
    }

    $pdo->exec(sprintf(
        'CREATE DATABASE `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
        $config['database'],
    ));

    $GLOBALS['campusevent_concurrency_created'][$config['database']] = true;

    return $pdo;
}

/**
 * Drop the database only if this process created it and the name is still
 * allow-listed. Never uses IF EXISTS.
 *
 * @param  array{host: string, port: string, username: string, password: string, database: string}  $config
 */
function concurrency_drop_database(array $config): void
{
    if (! preg_match('/\Acampusevent_test_[a-z0-9_]{10,60}\z/', $config['database'])) {
        concurrency_fail('Refusing to drop a database that is not allow-listed.');
    }

    if (empty($GLOBALS['campusevent_concurrency_created'][$config['database']])) {
        concurrency_fail('Refusing to drop a database this process did not create: '.$config['database']);
    }

    try {
        $pdo = concurrency_admin_connection($config);
        $statement = $pdo->prepare(
            'SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?'
        );
        $statement->execute([$config['database']]);

        if ($statement->fetchColumn() === false) {
            return;
        }

        $pdo->exec('DROP DATABASE `'.$config['database'].'`');
    } catch (Throwable $exception) {
        fwrite(STDERR, 'Temporary database cleanup warning: '.$exception->getMessage().PHP_EOL);
    }
}

/**
 * @param  array{host: string, port: string, username: string, password: string}  $config
 */
function concurrency_admin_connection(array $config): PDO
{
    return new PDO(
        "mysql:host={$config['host']};port={$config['port']}",
        $config['username'],
        $config['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
    );
}

/**
 * Environment passed to every worker process.
 *
 * @param  array{host: string, port: string, username: string, password: string, database: string}  $config
 * @return array<string, string>
 */
function concurrency_worker_environment(array $config): array
{
    $environment = getenv();
    $environment['DB_CONNECTION'] = 'mysql';
    $environment['DB_HOST'] = $config['host'];
    $environment['DB_PORT'] = $config['port'];
    $environment['DB_USERNAME'] = $config['username'];
    $environment['DB_PASSWORD'] = $config['password'];
    $environment['DB_DATABASE'] = $config['database'];
    $environment['APP_ENV'] = 'local';

    return array_map('strval', $environment);
}

/**
 * Block a worker until the parent releases the rendezvous barrier.
 */
function concurrency_wait_for_start(int $workerId): void
{
    $gate = getenv('CONCURRENCY_GATE');

    if ($gate === false || $gate === '') {
        return;
    }

    file_put_contents($gate.DIRECTORY_SEPARATOR.'ready-'.$workerId, '1');

    $deadline = microtime(true) + 300;

    while (! is_file($gate.DIRECTORY_SEPARATOR.'go')) {
        if (microtime(true) > $deadline) {
            fwrite(STDERR, "Worker {$workerId} timed out waiting for the start barrier.\n");
            exit(3);
        }

        usleep(2000);
    }
}

/**
 * Emit a single JSON line with the worker result and its own timing.
 *
 * @param  array<string, mixed>  $payload
 */
function concurrency_emit(array $payload): void
{
    echo json_encode($payload, JSON_THROW_ON_ERROR).PHP_EOL;
}

/**
 * Start all worker processes, wait until every worker is ready, release them
 * together, then collect their JSON results.
 *
 * A worker that exits before the barrier is reported with its stderr instead
 * of waiting for the full timeout. The gate directory and child processes are
 * always cleaned up, including on failure, so later runs cannot inherit
 * orphaned workers or stale ready files.
 *
 * @param  list<list<string>>  $commands
 * @param  array<string, string>  $environment
 * @return list<array<string, mixed>>
 */
function concurrency_run_workers(array $commands, array $environment): array
{
    $gate = sys_get_temp_dir().DIRECTORY_SEPARATOR.'campusevent-gate-'.bin2hex(random_bytes(8));

    if (! mkdir($gate, 0700, true)) {
        concurrency_fail('Unable to create the rendezvous directory.');
    }

    $environment['CONCURRENCY_GATE'] = $gate;
    $processes = [];

    foreach ($commands as $index => $command) {
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $workerEnvironment = $environment;
        $workerEnvironment['CONCURRENCY_WORKER_ID'] = (string) $index;

        $process = proc_open($command, $descriptors, $pipes, __DIR__, $workerEnvironment);

        if (! is_resource($process)) {
            concurrency_cleanup_workers($processes, $gate);
            concurrency_fail('Failed to start worker '.$index.'.');
        }

        $processes[$index] = ['process' => $process, 'pipes' => $pipes];
    }

    $readyDeadline = microtime(true) + 180;
    $failedWorkers = [];

    while (count(glob($gate.DIRECTORY_SEPARATOR.'ready-*') ?: []) < count($commands)) {
        foreach ($processes as $index => $worker) {
            $status = proc_get_status($worker['process']);

            if ($status['running']) {
                continue;
            }

            $failedWorkers[$index] = [
                'exit_code' => $status['exitcode'],
                'stdout' => trim((string) stream_get_contents($worker['pipes'][1])),
                'stderr' => trim((string) stream_get_contents($worker['pipes'][2])),
            ];
        }

        if ($failedWorkers !== []) {
            $details = [];

            foreach ($failedWorkers as $index => $worker) {
                $detail = 'worker '.$index.' exited with code '.$worker['exit_code'];

                if ($worker['stderr'] !== '') {
                    $detail .= ': '.$worker['stderr'];
                } elseif ($worker['stdout'] !== '') {
                    $detail .= ': '.$worker['stdout'];
                }

                $details[] = $detail;
            }

            concurrency_cleanup_workers($processes, $gate);
            concurrency_fail('Worker process failed before the start barrier: '.implode(' | ', $details));
        }

        if (microtime(true) > $readyDeadline) {
            concurrency_cleanup_workers($processes, $gate);
            concurrency_fail('Workers did not reach the start barrier in time.');
        }

        usleep(5000);
    }

    touch($gate.DIRECTORY_SEPARATOR.'go');

    $results = [];

    foreach ($processes as $index => $worker) {
        $stdout = stream_get_contents($worker['pipes'][1]);
        $stderr = stream_get_contents($worker['pipes'][2]);

        fclose($worker['pipes'][0]);
        fclose($worker['pipes'][1]);
        fclose($worker['pipes'][2]);
        proc_close($worker['process']);

        $result = concurrency_parse_output($index, trim((string) $stdout), trim((string) $stderr));
        $results[] = $result;
    }

    concurrency_cleanup_gate($gate);

    return $results;
}

/**
 * Terminate and close every worker, then remove the rendezvous directory.
 *
 * @param  array<int, array{process: resource, pipes: array<int, resource>}>  $processes
 */
function concurrency_cleanup_workers(array $processes, string $gate): void
{
    foreach ($processes as $worker) {
        if (is_resource($worker['process'])) {
            @proc_terminate($worker['process']);
        }

        foreach ($worker['pipes'] as $pipe) {
            if (is_resource($pipe)) {
                @fclose($pipe);
            }
        }

        if (is_resource($worker['process'])) {
            @proc_close($worker['process']);
        }
    }

    concurrency_cleanup_gate($gate);
}

function concurrency_cleanup_gate(string $gate): void
{
    foreach (glob($gate.DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
        @unlink($file);
    }

    @rmdir($gate);
}

/**
 * @return array<string, mixed>
 */
function concurrency_parse_output(int $index, string $stdout, string $stderr): array
{
    $lines = preg_split('/\R/', $stdout) ?: [];
    $lastLine = '';

    foreach (array_reverse($lines) as $line) {
        if (trim($line) !== '') {
            $lastLine = trim($line);
            break;
        }
    }

    $decoded = json_decode($lastLine, true);

    if (is_array($decoded)) {
        return ['worker' => $index, 'raw' => $stdout, ...$decoded];
    }

    return [
        'worker' => $index,
        'ok' => false,
        'result' => 'ERROR',
        'status' => null,
        'message' => 'Unparseable worker output: '.($lastLine !== '' ? $lastLine : $stderr),
        'raw' => $stdout,
    ];
}

function concurrency_fail(string $message): never
{
    fwrite(STDERR, $message.PHP_EOL);
    exit(2);
}
