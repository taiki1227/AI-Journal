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

$pageTitle = '新しいパスワード設定';
$layoutType = 'auth';
$activeNav = '';
$bodyClass = 'auth-page';
$headerAction = ['href' => 'login.php', 'label' => 'ログイン'];
require __DIR__ . '/app/header.php';
?>
<main class="auth-main">
    <section class="auth-card" aria-labelledby="reset-title">
        <div class="auth-heading">
            <p class="eyebrow">PASSWORD RESET</p>
            <h1 id="reset-title">新しいパスワード設定</h1>
        </div>

        <?php if ($error !== null): ?>
            <div class="notice error"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if (!$tokenIsValid): ?>
            <div class="notice error">再設定URLが無効、または有効期限が切れています。</div>
            <p class="muted">もう一度、パスワード再設定メールを送信してください。</p>
            <a class="back-link-card" href="forgot_password.php">
                <span>再設定メールを送信する</span>
                <span aria-hidden="true">→</span>
            </a>
        <?php else: ?>
            <p class="muted"><?= e((string)$user['name']) ?> さんの新しいパスワードを設定します。</p>
            <form method="post" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="token" value="<?= e($token) ?>">
                <label>
                    <span>新しいパスワード</span>
                    <input type="password" name="password" minlength="8" autocomplete="new-password" required>
                </label>
                <label>
                    <span>新しいパスワード確認</span>
                    <input type="password" name="password_confirm" minlength="8" autocomplete="new-password" required>
                </label>
                <button type="submit">パスワードを変更</button>
            </form>
        <?php endif; ?>

        <a class="text-back-link" href="login.php">ログイン画面へ戻る</a>
    </section>
</main>
<?php require __DIR__ . '/app/footer.php'; ?>
