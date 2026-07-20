<?php

declare(strict_types=1);

require __DIR__ . '/app/account.php';

if (current_user_id() !== null) {
    redirect('index.php');
}

ensure_account_schema();

$error = null;
$sent = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = normalize_email(
        (string)($_POST['email'] ?? '')
    );

    if (
        filter_var(
            $email,
            FILTER_VALIDATE_EMAIL
        ) === false
    ) {
        $error =
            'メールアドレスを正しく入力してください。';
    } else {
        try {
            $user = find_user_by_email($email);

            if (
                $user !== null
                && !password_reset_request_is_recent(
                    $user['reset_requested_at']
                        ?? null
                )
            ) {
                $token = create_password_reset_token(
                    (int)$user['id']
                );

                $mailSent =
                    send_password_reset_email(
                        $email,
                        (string)$user['name'],
                        $token
                    );

                if (!$mailSent) {
                    error_log(
                        'Password reset email could not be sent.'
                    );
                }
            }

            // 登録有無を外部から判別しにくくするため、
            // 未登録・送信失敗の場合も同じ画面を表示します。
            $sent = true;
        } catch (Throwable $exception) {
            error_log($exception->getMessage());
            $sent = true;
        }
    }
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
    <title>パスワード再設定 | AI Journal</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="container narrow">
    <section class="card">
        <p class="eyebrow">Password Reset</p>
        <h1>パスワード再設定</h1>

        <p class="muted">
            登録したメールアドレスへ、
            有効期限1時間の再設定URLを送信します。
        </p>

        <?php if ($sent): ?>
            <div class="notice success">
                登録済みのメールアドレスであれば、
                再設定リンクを送信しました。
                迷惑メールフォルダもご確認ください。
            </div>
        <?php endif; ?>

        <?php if ($error !== null): ?>
            <div class="notice error">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <?php if (!$sent): ?>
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

                <button type="submit">
                    再設定メールを送信
                </button>
            </form>
        <?php endif; ?>

        <div class="auth-links">
            <a href="login.php">
                ログイン画面へ戻る
            </a>
        </div>
    </section>
</main>
<footer class="site-footer">
    <div class="footer-inner">
        <p class="footer-copy">AI Journal</p>
        <div class="footer-links">
            <a href="privacy.php">プライバシーポリシー</a>
            <a href="terms.php">利用規約</a>
        </div>
    </div>
</footer>
</body>
</html>
