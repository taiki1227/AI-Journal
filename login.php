<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

if (current_user_id() !== null) {
    redirect('index.php');
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $statement = db()->prepare("
        SELECT id, password_hash
        FROM users
        WHERE email = :email
        LIMIT 1
    ");

    $statement->execute(['email' => $email]);
    $user = $statement->fetch();

    if (
        $user
        && password_verify($password, (string)$user['password_hash'])
    ) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        redirect('index.php');
    }

    $error = 'メールアドレスまたはパスワードが違います。';
}
?>
<!doctype html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ログイン</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="container narrow">
    <section class="card">
        <h1>AI Journal</h1>
        <p class="muted">ログインして日記を開く</p>

        <?php if ($error !== null): ?>
            <div class="notice error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <label>
                メールアドレス
                <input type="email" name="email" required>
            </label>

            <label>
                パスワード
                <input type="password" name="password" required>
            </label>

            <button type="submit">ログイン</button>
        </form>
    </section>
</main>
</body>
</html>
