<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

$error = null;
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = '名前と正しいメールアドレスを入力してください。';
    } elseif (mb_strlen($password) < 8) {
        $error = 'パスワードは8文字以上にしてください。';
    } else {
        try {
            $pdo = db();

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS users (
                    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(100) NULL,
                    email VARCHAR(255) NOT NULL UNIQUE,
                    password_hash VARCHAR(255) NOT NULL,
                    reset_token_hash CHAR(64) NULL,
                    reset_token_expires_at DATETIME NULL,
                    reset_requested_at DATETIME NULL,
                    age_confirmed_at DATETIME NULL,
                    terms_accepted_at DATETIME NULL,
                    terms_version VARCHAR(20) NULL,
                    privacy_version VARCHAR(20) NULL,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                        ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB
                  DEFAULT CHARSET=utf8mb4
                  COLLATE=utf8mb4_unicode_ci
            ");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS journal_entries (
                    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    user_id BIGINT UNSIGNED NOT NULL,
                    entry_date DATE NOT NULL,
                    content TEXT NOT NULL,
                    ai_reply TEXT NULL,
                    ai_summary TEXT NULL,
                    emotions_json JSON NULL,
                    topics_json JSON NULL,
                    ai_insight TEXT NULL,
                    ai_status ENUM('pending','completed','failed')
                        NOT NULL DEFAULT 'pending',
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                        ON UPDATE CURRENT_TIMESTAMP,
                    CONSTRAINT fk_journal_entries_user
                        FOREIGN KEY (user_id)
                        REFERENCES users(id)
                        ON DELETE CASCADE,
                    CONSTRAINT uq_journal_entries_user_date
                        UNIQUE (user_id, entry_date),
                    INDEX idx_journal_entries_user_date (
                        user_id,
                        entry_date
                    )
                ) ENGINE=InnoDB
                  DEFAULT CHARSET=utf8mb4
                  COLLATE=utf8mb4_unicode_ci
            ");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS weekly_reports (
                    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    user_id BIGINT UNSIGNED NOT NULL,
                    week_start_date DATE NOT NULL,
                    week_end_date DATE NOT NULL,
                    ai_summary TEXT NULL,
                    emotions_json JSON NULL,
                    topics_json JSON NULL,
                    insights_json JSON NULL,
                    change_from_previous_week TEXT NULL,
                    source_entry_count INT UNSIGNED NOT NULL DEFAULT 0,
                    ai_status ENUM('pending','completed','failed')
                        NOT NULL DEFAULT 'pending',
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                        ON UPDATE CURRENT_TIMESTAMP,
                    CONSTRAINT fk_weekly_reports_user
                        FOREIGN KEY (user_id)
                        REFERENCES users(id)
                        ON DELETE CASCADE,
                    CONSTRAINT uq_weekly_reports_user_start
                        UNIQUE (user_id, week_start_date)
                ) ENGINE=InnoDB
                  DEFAULT CHARSET=utf8mb4
                  COLLATE=utf8mb4_unicode_ci
            ");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS monthly_reports (
                    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    user_id BIGINT UNSIGNED NOT NULL,
                    month_start_date DATE NOT NULL,
                    month_end_date DATE NOT NULL,
                    ai_summary TEXT NULL,
                    emotions_json JSON NULL,
                    topics_json JSON NULL,
                    insights_json JSON NULL,
                    change_from_previous_month TEXT NULL,
                    source_entry_count INT UNSIGNED NOT NULL DEFAULT 0,
                    ai_status ENUM('pending','completed','failed')
                        NOT NULL DEFAULT 'pending',
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                        ON UPDATE CURRENT_TIMESTAMP,
                    CONSTRAINT fk_monthly_reports_user
                        FOREIGN KEY (user_id)
                        REFERENCES users(id)
                        ON DELETE CASCADE,
                    CONSTRAINT uq_monthly_reports_user_start
                        UNIQUE (user_id, month_start_date)
                ) ENGINE=InnoDB
                  DEFAULT CHARSET=utf8mb4
                  COLLATE=utf8mb4_unicode_ci
            ");

            $statement = $pdo->prepare("
                INSERT INTO users (name, email, password_hash)
                VALUES (:name, :email, :password_hash)
                ON DUPLICATE KEY UPDATE
                    name = VALUES(name),
                    password_hash = VALUES(password_hash),
                    updated_at = CURRENT_TIMESTAMP
            ");

            $statement->execute([
                'name' => $name,
                'email' => $email,
                'password_hash' => password_hash(
                    $password,
                    PASSWORD_DEFAULT
                ),
            ]);

            $success = true;
        } catch (Throwable $exception) {
            $error = 'セットアップに失敗しました。DB設定を確認してください。';
            error_log($exception->getMessage());
        }
    }
}
?>
<!doctype html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>セットアップ</title>
    <link rel="stylesheet" href="assets/style.css?v=20260720-auth-redesign-2">
</head>
<body>
<main class="container narrow">
    <section class="card">
        <h1>AI Journal セットアップ</h1>

        <?php if ($success): ?>
            <div class="notice success">
                セットアップが完了しました。
            </div>
            <p><a class="button" href="login.php">ログインする</a></p>
            <p class="muted">
                ログイン確認後、install.phpはサーバーから削除してください。
            </p>
        <?php else: ?>
            <?php if ($error !== null): ?>
                <div class="notice error"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                <label>
                    名前
                    <input type="text" name="name" required>
                </label>

                <label>
                    メールアドレス
                    <input type="email" name="email" required>
                </label>

                <label>
                    パスワード（8文字以上）
                    <input type="password" name="password" minlength="8" required>
                </label>

                <button type="submit">セットアップする</button>
            </form>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
