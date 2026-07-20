<?php

declare(strict_types=1);

require __DIR__ . '/app/account.php';

$userId = require_login();
ensure_account_schema();

$user = get_current_user_account($userId);

if ($user === null) {
    destroy_current_session();
    redirect('login.php');
}

$error = null;

$counts = [
    'journals' => 0,
    'weekly' => 0,
    'monthly' => 0,
];

$countQueries = [
    'journals' =>
        'SELECT COUNT(*) FROM journal_entries WHERE user_id = :user_id',
    'weekly' =>
        'SELECT COUNT(*) FROM weekly_reports WHERE user_id = :user_id',
    'monthly' =>
        'SELECT COUNT(*) FROM monthly_reports WHERE user_id = :user_id',
];

foreach ($countQueries as $key => $sql) {
    $statement = db()->prepare($sql);
    $statement->execute([
        'user_id' => $userId,
    ]);
    $counts[$key] =
        (int)$statement->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $password =
        (string)($_POST['password'] ?? '');

    $confirmation = trim(
        (string)(
            $_POST['delete_confirmation']
            ?? ''
        )
    );

    $statement = db()->prepare("
        SELECT password_hash
        FROM users
        WHERE id = :id
        LIMIT 1
    ");

    $statement->execute([
        'id' => $userId,
    ]);

    $passwordHash = $statement->fetchColumn();

    if (
        !is_string($passwordHash)
        || !password_verify(
            $password,
            $passwordHash
        )
    ) {
        $error =
            '現在のパスワードが違います。';
    } elseif ($confirmation !== '削除する') {
        $error =
            '確認欄に「削除する」と入力してください。';
    } else {
        try {
            $pdo = db();
            $pdo->beginTransaction();

            $delete = $pdo->prepare("
                DELETE FROM users
                WHERE id = :id
            ");

            $delete->execute([
                'id' => $userId,
            ]);

            $pdo->commit();

            destroy_current_session();

            redirect('login.php?deleted=1');
        } catch (Throwable $exception) {
            if (
                isset($pdo)
                && $pdo instanceof PDO
                && $pdo->inTransaction()
            ) {
                $pdo->rollBack();
            }

            error_log($exception->getMessage());

            $error =
                'アカウントの削除に失敗しました。';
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
    <title>アカウント | AI Journal</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="index.php">
            <span class="brand-title">AI Journal</span>
            <span class="brand-subcopy">AIと一緒に、気持ちと思考をやさしく整理する</span>
        </a>

        <nav>
            <a href="index.php">日記</a>
            <a href="reports.php">振り返り</a>
            <a href="logout.php">ログアウト</a>
        </nav>
    </div>
</header>

<main class="container narrow">
    <?php if ($error !== null): ?>
        <div class="notice error">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <section class="card">
        <h1>アカウント</h1>

        <dl class="account-summary">
            <div>
                <dt>名前</dt>
                <dd><?= e((string)$user['name']) ?></dd>
            </div>
            <div>
                <dt>メールアドレス</dt>
                <dd><?= e((string)$user['email']) ?></dd>
            </div>
            <div>
                <dt>登録日</dt>
                <dd><?= e((string)$user['created_at']) ?></dd>
            </div>
        </dl>

        <p>
            <a href="forgot_password.php">
                パスワードを再設定する
            </a>
        </p>
    </section>

    <section class="card danger-zone">
        <h2>退会・全データ削除</h2>

        <p>
            退会すると、アカウントに紐づく以下のデータを
            データベースから削除します。
        </p>

        <ul>
            <li>
                日記 <?= $counts['journals'] ?> 件
            </li>
            <li>
                週次レポート <?= $counts['weekly'] ?> 件
            </li>
            <li>
                月次レポート <?= $counts['monthly'] ?> 件
            </li>
            <li>
                AIの回答・要約・感情・話題・インサイト
            </li>
        </ul>

        <p class="notice error">
            この操作は取り消せません。
        </p>

        <form method="post">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(csrf_token()) ?>"
            >

            <label>
                現在のパスワード
                <input
                    type="password"
                    name="password"
                    autocomplete="current-password"
                    required
                >
            </label>

            <label>
                確認のため「削除する」と入力
                <input
                    type="text"
                    name="delete_confirmation"
                    autocomplete="off"
                    required
                >
            </label>

            <button
                type="submit"
                class="danger"
            >
                アカウントと全データを削除
            </button>
        </form>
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
