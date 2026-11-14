<?php

declare(strict_types=1);

$root = $argv[1] ?? getcwd();
$envFile = rtrim($root, '/\\') . DIRECTORY_SEPARATOR . '.env';
if (! is_readable($envFile)) {
    fwrite(STDERR, "No .env at {$envFile}\n");
    exit(1);
}

$vars = [];
foreach (file($envFile) as $line) {
    $line = trim($line);
    if ($line === '' || str_starts_with($line, '#') || ! str_contains($line, '=')) {
        continue;
    }
    [$k, $v] = explode('=', $line, 2);
    $vars[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
}

$db = $vars['DB_DATABASE'] ?? '';
$pw = $vars['DB_PASSWORD'] ?? '';

foreach (['localhost', '127.0.0.1'] as $host) {
    foreach (['argussl', 'argussl_fleet'] as $user) {
        try {
            new PDO("mysql:host={$host};dbname={$db}", $user, $pw, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            echo "{$host} {$user}: OK\n";
        } catch (Throwable $e) {
            echo "{$host} {$user}: FAIL\n";
        }
    }
}