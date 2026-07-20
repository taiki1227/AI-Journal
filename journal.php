<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

$userId = require_login();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    http_response_code(404);
    exit('日記が見つかりません。');
}

$statement = db()->prepare("
    SELECT id, entry_date, content
    FROM journal_entries
    WHERE id = :id
      AND user_id = :user_id
    LIMIT 1
");

$statement->execute([
    'id' => $id,
    'user_id' => $userId,
]);

$entry = $statement->fetch();

if (!$entry) {
    http_response_code(404);
    exit('日記が見つかりません。');
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $entryDate = (string)($_POST['entry_date'] ?? '');
    $content = trim((string)($_POST['content'] ?? ''));

    if ($entryDate === '' || $content === '') {
        $error = '日付と日記を入力してください。';
    } else {
        try {
            $statement = db()->prepare("
                UPDATE journal_entries
                SET
                    entry_date = :entry_date,
                    content = :content,
                    ai_reply = NULL,
                    ai_summary = NULL,
                    emotions_json = NULL,
                    topics_json = NULL,
                    ai_insight = NULL,
                    ai_status = 'pending'
                WHERE id = :id
                  AND user_id = :user_id
            ");

            $statement->execute([
                'entry_date' => $entryDate,
                'content' => $content,
                'id' => $id,
                'user_id' => $userId,
            ]);

            redirect('journal.php?id=' . $id . '&saved=1');
        } catch (Throwable $exception) {
            error_log($exception->getMessage());
            $error = '更新に失敗しました。同じ日付の日記がないか確認してください。';
        }
    }
}
?>
<!doctype html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>日記を編集</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="index.php">AI Journal</a>
        <nav>
            <a href="index.php">日記</a>
            <a href="account.php">アカウント</a>
            <a href="logout.php">ログアウト</a>
        </nav>
    </div>
</header>

<main class="container narrow">
    <?php if (isset($_GET['saved'])): ?>
        <div class="notice success">日記を更新しました。</div>
    <?php endif; ?>

    <?php if ($error !== null): ?>
        <div class="notice error"><?= e($error) ?></div>
    <?php endif; ?>

    <section class="card">
        <h1>日記を編集</h1>

        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <label>
                日付
                <input
                    type="date"
                    name="entry_date"
                    value="<?= e((string)$entry['entry_date']) ?>"
                    required
                >
            </label>

            <label>
                内容
                <textarea name="content" required><?= e((string)$entry['content']) ?></textarea>
            </label>

            <button type="submit">更新する</button>
        </form>

        <form method="post" action="delete.php" class="danger-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= (int)$entry['id'] ?>">
            <button type="submit" class="button danger">
                この日記を削除
            </button>
        </form>
    </section>
</main>
</body>
</html>
