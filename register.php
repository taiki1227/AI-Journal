<?php

declare(strict_types=1);

require __DIR__ . '/app/account.php';

if (current_user_id() !== null) {
    redirect('index.php');
}

ensure_account_schema();

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name = trim((string)($_POST['name'] ?? ''));
    $email = normalize_email(
        (string)($_POST['email'] ?? '')
    );
    $password = (string)($_POST['password'] ?? '');
    $passwordConfirm = (string)(
        $_POST['password_confirm']
        ?? ''
    );
    $ageConfirmed =
        (string)($_POST['age_confirmed'] ?? '')
        === '1';
    $termsAccepted =
        (string)($_POST['terms_accepted'] ?? '')
        === '1';

    if ($name === '' || mb_strlen($name) > 100) {
        $error = '名前を100文字以内で入力してください。';
    } elseif (
        filter_var(
            $email,
            FILTER_VALIDATE_EMAIL
        ) === false
    ) {
        $error = 'メールアドレスを正しく入力してください。';
    } elseif (find_user_by_email($email) !== null) {
        $error = 'このメールアドレスはすでに登録されています。';
    } elseif (mb_strlen($password) < 8) {
        $error = 'パスワードは8文字以上にしてください。';
    } elseif ($password !== $passwordConfirm) {
        $error = '確認用パスワードが一致しません。';
    } elseif (!$ageConfirmed) {
        $error = '18歳以上であることの確認が必要です。';
    } elseif (!$termsAccepted) {
        $error =
            '利用規約とプライバシーポリシーへの同意が必要です。';
    } else {
        try {
            $statement = db()->prepare("
                INSERT INTO users (
                    name,
                    email,
                    password_hash,
                    age_confirmed_at,
                    terms_accepted_at,
                    terms_version,
                    privacy_version
                ) VALUES (
                    :name,
                    :email,
                    :password_hash,
                    CURRENT_TIMESTAMP,
                    CURRENT_TIMESTAMP,
                    :terms_version,
                    :privacy_version
                )
            ");

            $statement->execute([
                'name' => $name,
                'email' => $email,
                'password_hash' => password_hash(
                    $password,
                    PASSWORD_DEFAULT
                ),
                'terms_version' =>
                    AI_JOURNAL_TERMS_VERSION,
                'privacy_version' =>
                    AI_JOURNAL_PRIVACY_VERSION,
            ]);

            session_regenerate_id(true);
            $_SESSION['user_id'] =
                (int)db()->lastInsertId();

            redirect('index.php?registered=1');
        } catch (PDOException $exception) {
            error_log($exception->getMessage());

            if (
                (int)($exception->errorInfo[1] ?? 0)
                === 1062
            ) {
                $error =
                    'このメールアドレスはすでに登録されています。';
            } else {
                $error =
                    'アカウント登録に失敗しました。';
            }
        } catch (Throwable $exception) {
            error_log($exception->getMessage());
            $error = 'アカウント登録に失敗しました。';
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
    <title>新規登録 | AI Journal</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="container narrow">
    <section class="card auth-card">
        <p class="eyebrow">Register</p>
        <div class="auth-hero">
            <h1 class="auth-brand-title">AI Journal</h1>
            <p class="auth-brand-copy">
                毎日の記録をもとに、AIが感情や気づきを整理するジャーナルアプリ
            </p>
        </div>

        <h2 class="auth-page-title">新規登録</h2>
        <p class="muted auth-page-copy">
            アカウントを作成して、日記とAI振り返りを使い始めましょう。
            本サービスは18歳以上の方が利用できます。
        </p>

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
                名前
                <input
                    type="text"
                    name="name"
                    maxlength="100"
                    autocomplete="name"
                    required
                >
            </label>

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
                パスワード（8文字以上）
                <input
                    type="password"
                    name="password"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >
            </label>

            <label>
                パスワード確認
                <input
                    type="password"
                    name="password_confirm"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >
            </label>

            <label class="consent-check">
                <input
                    type="checkbox"
                    name="age_confirmed"
                    value="1"
                    required
                >
                <span class="consent-text">私は18歳以上です。</span>
            </label>

            <label class="consent-check">
                <input
                    type="checkbox"
                    name="terms_accepted"
                    value="1"
                    required
                >
                <span class="consent-text">
                    <a
                        href="terms.php"
                        target="_blank"
                        rel="noopener"
                    >利用規約</a>
                    および
                    <a
                        href="privacy.php"
                        target="_blank"
                        rel="noopener"
                    >プライバシーポリシー</a>
                    を確認し、同意します。
                </span>
            </label>

            <button type="submit">
                同意して登録する
            </button>
        </form>

        <div class="auth-links auth-links-single">
            <a class="link-card link-card-inline" href="login.php">
                <span class="link-card-title">登録済みの方はログイン</span>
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
