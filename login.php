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

$pageTitle = 'ログイン';
$layoutType = 'auth';
$activeNav = '';
$bodyClass = 'auth-page';
$headerAction = ['href' => 'register.php', 'label' => '新規登録'];
require __DIR__ . '/app/header.php';
?>
<main class="auth-main">
    <section class="auth-card" aria-labelledby="login-title">
        <div class="auth-heading">
            <p class="eyebrow">WELCOME BACK</p>
            <h1 id="login-title">ログイン</h1>
            <p>登録したメールアドレスとパスワードを入力してください。</p>
        </div>

        <?php if ($flash !== null): ?>
            <div class="notice success"><?= e($flash) ?></div>
        <?php endif; ?>

        <?php if (isset($_GET['deleted'])): ?>
            <div class="notice success">アカウントと保存データを削除しました。</div>
        <?php endif; ?>

        <?php if ($error !== null): ?>
            <div class="notice error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" class="auth-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <label>
                <span>メールアドレス</span>
                <input type="email" name="email" autocomplete="email" required>
            </label>

            <label>
                <span>パスワード</span>
                <input type="password" name="password" autocomplete="current-password" required>
            </label>

            <button type="submit">ログイン</button>
        </form>

        <div class="auth-actions" aria-label="その他の操作">
            <a class="auth-action-card" href="register.php">
                <span class="auth-action-icon" aria-hidden="true">＋</span>
                <span class="auth-action-body">
                    <strong>新規登録</strong>
                    <small>はじめて利用する方はこちら</small>
                </span>
                <span class="auth-action-arrow" aria-hidden="true">→</span>
            </a>

            <a class="auth-action-card" href="forgot_password.php">
                <span class="auth-action-icon" aria-hidden="true">↻</span>
                <span class="auth-action-body">
                    <strong>パスワードを忘れた方</strong>
                    <small>再設定用のメールを送信します</small>
                </span>
                <span class="auth-action-arrow" aria-hidden="true">→</span>
            </a>
        </div>
    </section>
</main>
<?php require __DIR__ . '/app/footer.php'; ?>
