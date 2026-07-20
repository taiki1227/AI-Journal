<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

const AI_JOURNAL_TERMS_VERSION = '2026-07-20';
const AI_JOURNAL_PRIVACY_VERSION = '2026-07-20';

function account_table_exists(string $table): bool
{
    $statement = db()->prepare("
        SELECT 1
        FROM INFORMATION_SCHEMA.TABLES
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = :table_name
        LIMIT 1
    ");

    $statement->execute([
        'table_name' => $table,
    ]);

    return (bool)$statement->fetchColumn();
}

function account_column_exists(
    string $table,
    string $column
): bool {
    $statement = db()->prepare("
        SELECT 1
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = :table_name
          AND COLUMN_NAME = :column_name
        LIMIT 1
    ");

    $statement->execute([
        'table_name' => $table,
        'column_name' => $column,
    ]);

    return (bool)$statement->fetchColumn();
}

function account_index_exists(
    string $table,
    string $indexName
): bool {
    $statement = db()->prepare("
        SELECT 1
        FROM INFORMATION_SCHEMA.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = :table_name
          AND INDEX_NAME = :index_name
        LIMIT 1
    ");

    $statement->execute([
        'table_name' => $table,
        'index_name' => $indexName,
    ]);

    return (bool)$statement->fetchColumn();
}

/**
 * 既存DBを壊さず、公開用アカウント機能の列を追加します。
 */
function ensure_account_schema(): void
{
    static $done = false;

    if ($done || !account_table_exists('users')) {
        return;
    }

    $pdo = db();

    $columns = [
        'reset_token_hash' =>
            "ALTER TABLE users ADD reset_token_hash CHAR(64) NULL",
        'reset_token_expires_at' =>
            "ALTER TABLE users ADD reset_token_expires_at DATETIME NULL",
        'reset_requested_at' =>
            "ALTER TABLE users ADD reset_requested_at DATETIME NULL",
        'age_confirmed_at' =>
            "ALTER TABLE users ADD age_confirmed_at DATETIME NULL",
        'terms_accepted_at' =>
            "ALTER TABLE users ADD terms_accepted_at DATETIME NULL",
        'terms_version' =>
            "ALTER TABLE users ADD terms_version VARCHAR(20) NULL",
        'privacy_version' =>
            "ALTER TABLE users ADD privacy_version VARCHAR(20) NULL",
    ];

    foreach ($columns as $column => $sql) {
        if (!account_column_exists('users', $column)) {
            $pdo->exec($sql);
        }
    }

    if (
        !account_index_exists(
            'users',
            'idx_users_reset_token_hash'
        )
    ) {
        $pdo->exec("
            CREATE INDEX idx_users_reset_token_hash
            ON users (reset_token_hash)
        ");
    }

    if (
        !account_index_exists(
            'users',
            'idx_users_reset_requested_at'
        )
    ) {
        $pdo->exec("
            CREATE INDEX idx_users_reset_requested_at
            ON users (reset_requested_at)
        ");
    }

    $done = true;
}

function normalize_email(string $email): string
{
    return strtolower(trim($email));
}

function find_user_by_email(string $email): ?array
{
    ensure_account_schema();

    $statement = db()->prepare("
        SELECT
            id,
            name,
            email,
            password_hash,
            reset_requested_at
        FROM users
        WHERE email = :email
        LIMIT 1
    ");

    $statement->execute([
        'email' => normalize_email($email),
    ]);

    $user = $statement->fetch();

    return $user ?: null;
}

function get_current_user_account(int $userId): ?array
{
    ensure_account_schema();

    $statement = db()->prepare("
        SELECT
            id,
            name,
            email,
            created_at,
            age_confirmed_at,
            terms_accepted_at,
            terms_version,
            privacy_version
        FROM users
        WHERE id = :id
        LIMIT 1
    ");

    $statement->execute([
        'id' => $userId,
    ]);

    $user = $statement->fetch();

    return $user ?: null;
}

function flash_set(string $message): void
{
    $_SESSION['flash_message'] = $message;
}

function flash_get(): ?string
{
    $message = $_SESSION['flash_message'] ?? null;
    unset($_SESSION['flash_message']);

    return is_string($message) ? $message : null;
}

function create_password_reset_token(int $userId): string
{
    ensure_account_schema();

    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    $expiresAt = (new DateTimeImmutable('+1 hour'))
        ->format('Y-m-d H:i:s');

    $statement = db()->prepare("
        UPDATE users
        SET
            reset_token_hash = :token_hash,
            reset_token_expires_at = :expires_at,
            reset_requested_at = CURRENT_TIMESTAMP
        WHERE id = :id
    ");

    $statement->execute([
        'token_hash' => $tokenHash,
        'expires_at' => $expiresAt,
        'id' => $userId,
    ]);

    return $token;
}

function password_reset_request_is_recent(
    ?string $requestedAt
): bool {
    if ($requestedAt === null || $requestedAt === '') {
        return false;
    }

    try {
        $requested = new DateTimeImmutable($requestedAt);
    } catch (Throwable) {
        return false;
    }

    return $requested > new DateTimeImmutable('-60 seconds');
}

function find_user_by_reset_token(string $token): ?array
{
    ensure_account_schema();

    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }

    $statement = db()->prepare("
        SELECT
            id,
            name,
            email,
            reset_token_expires_at
        FROM users
        WHERE reset_token_hash = :token_hash
        LIMIT 1
    ");

    $statement->execute([
        'token_hash' => hash('sha256', $token),
    ]);

    $user = $statement->fetch();

    if (
        !$user
        || empty($user['reset_token_expires_at'])
    ) {
        return null;
    }

    try {
        $expiresAt = new DateTimeImmutable(
            (string)$user['reset_token_expires_at']
        );
    } catch (Throwable) {
        return null;
    }

    if ($expiresAt < new DateTimeImmutable('now')) {
        return null;
    }

    return $user;
}

function reset_user_password(
    int $userId,
    string $password
): void {
    ensure_account_schema();

    $statement = db()->prepare("
        UPDATE users
        SET
            password_hash = :password_hash,
            reset_token_hash = NULL,
            reset_token_expires_at = NULL,
            reset_requested_at = NULL,
            updated_at = CURRENT_TIMESTAMP
        WHERE id = :id
    ");

    $statement->execute([
        'password_hash' => password_hash(
            $password,
            PASSWORD_DEFAULT
        ),
        'id' => $userId,
    ]);
}

function is_https_request(): bool
{
    if (
        isset($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== ''
        && $_SERVER['HTTPS'] !== 'off'
    ) {
        return true;
    }

    return isset($_SERVER['HTTP_X_FORWARDED_PROTO'])
        && strtolower(
            (string)$_SERVER['HTTP_X_FORWARDED_PROTO']
        ) === 'https';
}

function app_public_url(
    string $path = '',
    array $params = []
): string {
    $config = app_config();
    $configured = trim(
        (string)($config['app']['app_url'] ?? '')
    );

    if ($configured !== '') {
        $baseUrl = rtrim($configured, '/');
    } else {
        $scheme = is_https_request() ? 'https' : 'http';
        $host = (string)(
            $_SERVER['HTTP_HOST']
            ?? 'journal.tkgstudio.com'
        );
        $scriptName = (string)(
            $_SERVER['SCRIPT_NAME']
            ?? '/index.php'
        );
        $scriptDir = str_replace(
            '\\',
            '/',
            dirname($scriptName)
        );
        $scriptDir = $scriptDir === '/'
            ? ''
            : rtrim($scriptDir, '/');

        $baseUrl = $scheme
            . '://'
            . $host
            . $scriptDir;
    }

    $url = $path === ''
        ? $baseUrl . '/'
        : $baseUrl . '/' . ltrim($path, '/');

    if ($params !== []) {
        $url .= '?' . http_build_query($params);
    }

    return $url;
}

function mime_header(string $value): string
{
    if (function_exists('mb_encode_mimeheader')) {
        return mb_encode_mimeheader(
            $value,
            'UTF-8',
            'B',
            "\r\n"
        );
    }

    return '=?UTF-8?B?'
        . base64_encode($value)
        . '?=';
}

function sanitized_mail_address(string $email): string
{
    return str_replace(
        ["\r", "\n", '<', '>'],
        '',
        trim($email)
    );
}

/**
 * @return array{email:string,name:string}
 */
function app_mail_from(): array
{
    $config = app_config();
    $app = $config['app'] ?? [];

    $host = preg_replace(
        '/:\d+$/',
        '',
        (string)(
            $_SERVER['HTTP_HOST']
            ?? 'journal.tkgstudio.com'
        )
    );

    $email = trim(
        (string)(
            $app['mail_from']
            ?? ('no-reply@' . $host)
        )
    );

    $name = trim(
        (string)(
            $app['mail_from_name']
            ?? ($app['name'] ?? 'AI Journal')
        )
    );

    return [
        'email' => sanitized_mail_address($email),
        'name' => $name,
    ];
}

function smtp_read_response($socket): string
{
    $response = '';

    while (($line = fgets($socket, 515)) !== false) {
        $response .= $line;

        if (preg_match('/^\d{3} /', $line)) {
            break;
        }
    }

    return $response;
}

function smtp_expect($socket, array $codes): string
{
    $response = smtp_read_response($socket);
    $code = (int)substr($response, 0, 3);

    if (!in_array($code, $codes, true)) {
        throw new RuntimeException(
            'SMTPエラー: ' . trim($response)
        );
    }

    return $response;
}

function smtp_command(
    $socket,
    string $command,
    array $codes
): string {
    fwrite($socket, $command . "\r\n");

    return smtp_expect($socket, $codes);
}

function send_smtp_mail(
    string $to,
    string $subject,
    string $body,
    array $smtp
): bool {
    $from = app_mail_from();
    $host = (string)($smtp['host'] ?? '');
    $port = (int)($smtp['port'] ?? 587);
    $secure = (string)($smtp['secure'] ?? 'tls');
    $username = (string)($smtp['username'] ?? '');
    $password = (string)($smtp['password'] ?? '');

    if ($host === '') {
        return false;
    }

    $remote = ($secure === 'ssl' ? 'ssl://' : '')
        . $host
        . ':'
        . $port;

    $errno = 0;
    $errstr = '';

    $socket = @stream_socket_client(
        $remote,
        $errno,
        $errstr,
        15,
        STREAM_CLIENT_CONNECT
    );

    if (!$socket) {
        return false;
    }

    stream_set_timeout($socket, 15);

    try {
        smtp_expect($socket, [220]);
        smtp_command($socket, 'EHLO localhost', [250]);

        if ($secure === 'tls') {
            smtp_command(
                $socket,
                'STARTTLS',
                [220]
            );

            if (
                !stream_socket_enable_crypto(
                    $socket,
                    true,
                    STREAM_CRYPTO_METHOD_TLS_CLIENT
                )
            ) {
                throw new RuntimeException(
                    'STARTTLSに失敗しました。'
                );
            }

            smtp_command(
                $socket,
                'EHLO localhost',
                [250]
            );
        }

        if ($username !== '' || $password !== '') {
            smtp_command(
                $socket,
                'AUTH LOGIN',
                [334]
            );
            smtp_command(
                $socket,
                base64_encode($username),
                [334]
            );
            smtp_command(
                $socket,
                base64_encode($password),
                [235]
            );
        }

        $fromEmail = sanitized_mail_address(
            $from['email']
        );
        $toEmail = sanitized_mail_address($to);

        smtp_command(
            $socket,
            'MAIL FROM:<'
                . $fromEmail
                . '>',
            [250]
        );
        smtp_command(
            $socket,
            'RCPT TO:<'
                . $toEmail
                . '>',
            [250, 251]
        );
        smtp_command($socket, 'DATA', [354]);

        $headers = [
            'From: '
                . mime_header($from['name'])
                . ' <'
                . $fromEmail
                . '>',
            'To: <' . $toEmail . '>',
            'Subject: ' . mime_header($subject),
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
        ];

        $message = implode(
            "\r\n",
            $headers
        )
            . "\r\n\r\n"
            . str_replace("\n.", "\n..", $body)
            . "\r\n.";

        smtp_command($socket, $message, [250]);
        smtp_command($socket, 'QUIT', [221]);
        fclose($socket);

        return true;
    } catch (Throwable $exception) {
        error_log($exception->getMessage());
        fclose($socket);

        return false;
    }
}

function send_app_mail(
    string $to,
    string $subject,
    string $body
): bool {
    $config = app_config();
    $app = $config['app'] ?? [];
    $smtp = $app['smtp'] ?? [];

    if (
        is_array($smtp)
        && !empty($smtp['enabled'])
    ) {
        return send_smtp_mail(
            $to,
            $subject,
            $body,
            $smtp
        );
    }

    $from = app_mail_from();

    $headers = [
        'From: '
            . mime_header($from['name'])
            . ' <'
            . $from['email']
            . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
    ];

    return mail(
        sanitized_mail_address($to),
        mime_header($subject),
        $body,
        implode("\r\n", $headers)
    );
}

function send_password_reset_email(
    string $to,
    string $name,
    string $token
): bool {
    $config = app_config();
    $appName = (string)(
        $config['app']['name']
        ?? 'AI Journal'
    );

    $resetUrl = app_public_url(
        'reset_password.php',
        ['token' => $token]
    );

    $subject = 'パスワード再設定 | ' . $appName;

    $body = <<<TEXT
{$name} さん

{$appName} のパスワード再設定を受け付けました。
以下のURLを開き、新しいパスワードを設定してください。

{$resetUrl}

このURLの有効期限は1時間です。
心当たりがない場合は、このメールを破棄してください。
TEXT;

    return send_app_mail(
        $to,
        $subject,
        $body
    );
}

function destroy_current_session(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool)$params['secure'],
            (bool)$params['httponly']
        );
    }

    session_destroy();
}
