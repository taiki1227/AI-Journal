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
    $email = normalize_email((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $passwordConfirm = (string)($_POST['password_confirm'] ?? '');
    $ageConfirmed = (string)($_POST['age_confirmed'] ?? '') === '1';
    $termsAccepted = (string)($_POST['terms_accepted'] ?? '') === '1';

    if ($name === '' || mb_strlen($name) > 100) {
        $error = '名前を100文字以内で入力してください。';
    } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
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
        $error = '利用規約とプライバシーポリシーへの同意が必要です。';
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
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'terms_version' => AI_JOURNAL_TERMS_VERSION,
                'privacy_version' => AI_JOURNAL_PRIVACY_VERSION,
            ]);

            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)db()->lastInsertId();

            redirect('index.php?registered=1');
        } catch (PDOException $exception) {
            error_log($exception->getMessage());

            if ((int)($exception->errorInfo[1] ?? 0) === 1062) {
                $error = 'このメールアドレスはすでに登録されています。';
            } else {
                $error = 'アカウント登録に失敗しました。';
            }
        } catch (Throwable $exception) {
            error_log($exception->getMessage());
            $error = 'アカウント登録に失敗しました。';
        }
    }
}

$pageTitle = '新規登録';
$layoutType = 'auth';
$activeNav = '';
$bodyClass = 'auth-page';
$headerAction = ['href' => 'login.php', 'label' => 'ログイン'];
require __DIR__ . '/app/header.php';
?>
<main class="auth-main">
    <section class="auth-card auth-card-wide" aria-labelledby="register-title">
        <div class="auth-heading">
            <p class="eyebrow">CREATE ACCOUNT</p>
            <h1 id="register-title">新規登録</h1>
            <p>日記を書いて、AIによる振り返りを始めましょう。18歳以上の方が利用できます。</p>
        </div>

        <?php if ($error !== null): ?>
            <div class="notice error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" class="auth-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="form-grid">
                <label>
                    <span class="field-label-row">
                        <span>名前</span>
                    </span>
                    <input type="text" name="name" maxlength="100" autocomplete="name" required>
                </label>

                <label>
                    <span class="field-label-row">
                        <span>メールアドレス</span>
                    </span>
                    <input type="email" name="email" autocomplete="email" required>
                </label>

                <label>
                    <span class="field-label-row">
                        <span>パスワード</span>
                        <small class="field-hint">8文字以上</small>
                    </span>
                    <input type="password" name="password" minlength="8" autocomplete="new-password" required>
                </label>

                <label>
                    <span class="field-label-row">
                        <span>パスワード確認</span>
                    </span>
                    <input type="password" name="password_confirm" minlength="8" autocomplete="new-password" required>
                </label>
            </div>

            <fieldset class="consent-panel">
                <legend>利用条件の確認</legend>

                <label class="consent-row">
                    <input type="checkbox" name="age_confirmed" value="1" required>
                    <span>私は18歳以上です。</span>
                </label>

                <label class="consent-row">
                    <input type="checkbox" name="terms_accepted" value="1" required>
                    <span>
                        <a href="terms.php" target="_blank" rel="noopener">利用規約</a>と
                        <a href="privacy.php" target="_blank" rel="noopener">プライバシーポリシー</a>を確認し、同意します。
                    </span>
                </label>
            </fieldset>

            <button type="submit">同意して登録する</button>
        </form>

        <a class="back-link-card" href="login.php">
            <span>登録済みの方はログイン</span>
            <span aria-hidden="true">→</span>
        </a>
    </section>
</main>
<?php require __DIR__ . '/app/footer.php'; ?>
