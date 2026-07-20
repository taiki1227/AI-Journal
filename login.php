<?php

declare(strict_types=1);

require __DIR__ . '/app/account.php';

if (current_user_id() !== null) {
    redirect('index.php');
}

ensure_account_schema();

$error = null;
$flash = flash_get();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = normalize_email(
        (string)($_POST['email'] ?? '')
    );
    $password = (string)($_POST['password'] ?? '');

    $statement = db()->prepare("
        SELECT id, password_hash
        FROM users
        WHERE email = :email
        LIMIT 1
    ");

    $statement->execute([
        'email' => $email,
    ]);

    $user = $statement->fetch();

    if (
        $user
        && password_verify(
            $password,
            (string)$user['password_hash']
        )
    ) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];

        redirect('index.php');
    }

    $error =
        'メールアドレスまたはパスワードが違います。';
}
?>
<!doctype html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >
    <title>ログイン | AI Journal</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="container narrow">
    <section class="card">
        <p class="eyebrow">Login</p>
        <h1>AI Journal</h1>
        <p class="muted">
            ログインして日記を開く
        </p>

        <?php if ($flash !== null): ?>
            <div class="notice success">
                <?= e($flash) ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['deleted'])): ?>
            <div class="notice success">
                アカウントと保存データを削除しました。
            </div>
        <?php endif; ?>

        <?php if ($error !== null): ?>
            <div class="notice error">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(csrf_token()) ?>"
            >

            <label>
                メールアドレス
                <input
                    type="email"
                    name="email"
                    autocomplete="email"
                    required
                >
            </label>

            <label>
                パスワード
                <input
                    type="password"
                    name="password"
                    autocomplete="current-password"
                    required
                >
            </label>

            <button type="submit">
                ログイン
            </button>
        </form>

        <div class="auth-links">
            <a href="register.php">
                新規登録
            </a>
            <a href="forgot_password.php">
                パスワードを忘れた方
            </a>
        </div>

        <div class="legal-links">
            <a href="privacy.php">
                プライバシーポリシー
            </a>
            <a href="terms.php">
                利用規約
            </a>
        </div>
    </section>
</main>
</body>
</html>
