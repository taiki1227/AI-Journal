<?php

declare(strict_types=1);

require __DIR__ . '/app/account.php';

ensure_account_schema();

$token = (string)(
    $_GET['token']
    ?? $_POST['token']
    ?? ''
);

$user = $token !== ''
    ? find_user_by_reset_token($token)
    : null;

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $user = $token !== ''
        ? find_user_by_reset_token($token)
        : null;

    $password =
        (string)($_POST['password'] ?? '');

    $passwordConfirm =
        (string)(
            $_POST['password_confirm']
            ?? ''
        );

    if ($user === null) {
        $error =
            '再設定URLが無効、または有効期限が切れています。';
    } elseif (mb_strlen($password) < 8) {
        $error =
            'パスワードは8文字以上にしてください。';
    } elseif ($password !== $passwordConfirm) {
        $error =
            '確認用パスワードが一致しません。';
    } else {
        try {
            reset_user_password(
                (int)$user['id'],
                $password
            );

            flash_set(
                'パスワードを再設定しました。'
                . '新しいパスワードでログインしてください。'
            );

            redirect('login.php');
        } catch (Throwable $exception) {
            error_log($exception->getMessage());
            $error =
                'パスワードの変更に失敗しました。';
        }
    }
}

$tokenIsValid = $user !== null;
?>
<!doctype html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >
    <title>新しいパスワード設定 | AI Journal</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="container narrow">
    <section class="card">
        <p class="eyebrow">Password Reset</p>
        <h1>新しいパスワード設定</h1>

        <?php if ($error !== null): ?>
            <div class="notice error">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <?php if (!$tokenIsValid): ?>
            <div class="notice error">
                再設定URLが無効、
                または有効期限が切れています。
            </div>

            <p class="muted">
                もう一度、パスワード再設定メールを
                送信してください。
            </p>

            <div class="auth-links">
                <a href="forgot_password.php">
                    再設定メールを送信する
                </a>
            </div>
        <?php else: ?>
            <p class="muted">
                <?= e((string)$user['name']) ?>
                さんの新しいパスワードを設定します。
            </p>

            <form method="post">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e(csrf_token()) ?>"
                >
                <input
                    type="hidden"
                    name="token"
                    value="<?= e($token) ?>"
                >

                <label>
                    新しいパスワード
                    <input
                        type="password"
                        name="password"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >
                </label>

                <label>
                    新しいパスワード確認
                    <input
                        type="password"
                        name="password_confirm"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >
                </label>

                <button type="submit">
                    パスワードを変更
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
