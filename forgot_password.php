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

$pageTitle = 'パスワード再設定';
$layoutType = 'auth';
$activeNav = '';
$bodyClass = 'auth-page';
$headerAction = ['href' => 'login.php', 'label' => 'ログイン'];
require __DIR__ . '/app/header.php';
?>
<main class="auth-main">
    <section class="auth-card" aria-labelledby="reset-request-title">
        <div class="auth-heading">
            <p class="eyebrow">PASSWORD RESET</p>
            <h1 id="reset-request-title">パスワード再設定</h1>
            <p>登録したメールアドレスへ、有効期限1時間の再設定URLを送信します。</p>
        </div>

        <?php if ($sent): ?>
            <div class="notice success">
                登録済みのメールアドレスであれば、再設定リンクを送信しました。迷惑メールフォルダもご確認ください。
            </div>
        <?php endif; ?>

        <?php if ($error !== null): ?>
            <div class="notice error"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if (!$sent): ?>
            <form method="post" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <label>
                    <span>メールアドレス</span>
                    <input type="email" name="email" autocomplete="email" required>
                </label>
                <button type="submit">再設定メールを送信</button>
            </form>
        <?php endif; ?>

        <a class="back-link-card" href="login.php">
            <span>ログイン画面へ戻る</span>
            <span aria-hidden="true">→</span>
        </a>
    </section>
</main>
<?php require __DIR__ . '/app/footer.php'; ?>
