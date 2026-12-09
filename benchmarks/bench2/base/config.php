<?php
declare(strict_types=1);
// Charge .env puis variables d'environnement (prioritaires)
$env = [];
if (is_file(__DIR__ . '/.env')) {
    foreach (file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        [$k, $v] = array_pad(explode('=', $line, 2), 2, '');
        $env[trim($k)] = trim($v);
    }
}
return [
    'db_host' => getenv('DB_HOST') ?: ($env['DB_HOST'] ?? '127.0.0.1'),
    'db_user' => getenv('DB_USER') ?: ($env['DB_USER'] ?? 'root'),
    'db_pass' => getenv('DB_PASS') !== false ? getenv('DB_PASS') : ($env['DB_PASS'] ?? ''),
    'db_name' => getenv('DB_NAME') ?: ($env['DB_NAME'] ?? 'bench_base'),
];
