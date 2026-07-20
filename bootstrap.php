<?php

declare(strict_types=1);

session_start();

$config = require __DIR__ . '/config.php';

date_default_timezone_set(
    (string)($config['app']['timezone'] ?? 'Asia/Tokyo')
);

function app_config(): array
{
    global $config;
    return $config;
}

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = app_config()['db'];

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        $config['host'],
        $config['name'],
        $config['charset']
    );

    $pdo = new PDO(
        $dsn,
        $config['user'],
        $config['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    return $pdo;
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function current_user_id(): ?int
{
    $id = $_SESSION['user_id'] ?? null;
    return is_int($id) ? $id : null;
}

function require_login(): int
{
    $userId = current_user_id();

    if ($userId === null) {
        redirect('login.php');
    }

    return $userId;
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return (string)$_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token)
        || !hash_equals(csrf_token(), $token)
    ) {
        http_response_code(419);
        exit('不正なリクエストです。ページを再読み込みしてください。');
    }
}

function gemini_config(): array
{
    $path = __DIR__ . '/gemini-config.php';

    if (!is_file($path)) {
        return [
            'enabled' => false,
            'api_key' => '',
            'model' => 'gemini-3.5-flash',
        ];
    }

    $gemini = require $path;

    return is_array($gemini) ? $gemini : [];
}

function ai_enabled(): bool
{
    $gemini = gemini_config();
    $key = trim((string)($gemini['api_key'] ?? ''));

    return (bool)($gemini['enabled'] ?? false)
        && $key !== ''
        && !str_contains($key, 'ここに');
}
