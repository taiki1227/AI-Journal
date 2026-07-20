<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/ai.php';

$userId = require_login();
$error = null;
$perPage = 10;
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1;
$page = max(1, $page);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $entryDate = (string)($_POST['entry_date'] ?? '');
    $content = trim((string)($_POST['content'] ?? ''));

    if ($entryDate === '' || $content === '') {
        $error = '日付と日記を入力してください。';
    } else {
        try {
            $statement = db()->prepare("
                INSERT INTO journal_entries (
                    user_id,
                    entry_date,
                    content,
                    ai_status
                ) VALUES (
                    :user_id,
                    :entry_date,
                    :content,
                    'pending'
                )
                ON DUPLICATE KEY UPDATE
                    content = VALUES(content),
                    ai_reply = NULL,
                    ai_summary = NULL,
                    emotions_json = NULL,
                    topics_json = NULL,
                    ai_insight = NULL,
                    ai_status = 'pending',
                    updated_at = CURRENT_TIMESTAMP
            ");

            $statement->execute([
                'user_id' => $userId,
                'entry_date' => $entryDate,
                'content' => $content,
            ]);

            if (ai_enabled()) {
                try {
                    $analysis = analyze_journal($content);

                    $statement = db()->prepare("
                        UPDATE journal_entries
                        SET
                            ai_reply = :reply,
                            ai_summary = :summary,
                            emotions_json = :emotions,
                            topics_json = :topics,
                            ai_insight = :insight,
                            ai_status = 'completed',
                            updated_at = CURRENT_TIMESTAMP
                        WHERE user_id = :user_id
                          AND entry_date = :entry_date
                    ");

                    $statement->execute([
                        'reply' => $analysis['reply'],
                        'summary' => $analysis['summary'],
                        'emotions' => json_encode(
                            $analysis['emotions'],
                            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                        ),
                        'topics' => json_encode(
                            $analysis['topics'],
                            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                        ),
                        'insight' => $analysis['insight'],
                        'user_id' => $userId,
                        'entry_date' => $entryDate,
                    ]);

                    redirect('index.php?saved=1&ai=completed');
                } catch (Throwable $aiException) {
                    error_log($aiException->getMessage());

                    $statement = db()->prepare("
                        UPDATE journal_entries
                        SET
                            ai_status = 'failed',
                            updated_at = CURRENT_TIMESTAMP
                        WHERE user_id = :user_id
                          AND entry_date = :entry_date
                    ");

                    $statement->execute([
                        'user_id' => $userId,
                        'entry_date' => $entryDate,
                    ]);

                    redirect('index.php?saved=1&ai=failed');
                }
            }

            redirect('index.php?saved=1');
        } catch (Throwable $exception) {
            error_log($exception->getMessage());
            $error = '日記の保存に失敗しました。';
        }
    }
}

$countStatement = db()->prepare("
    SELECT COUNT(*)
    FROM journal_entries
    WHERE user_id = :user_id
");
$countStatement->execute(['user_id' => $userId]);
$totalEntries = (int)$countStatement->fetchColumn();
$totalPages = max(1, (int)ceil($totalEntries / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$statement = db()->prepare("
    SELECT
        id,
        entry_date,
        content,
        ai_reply,
        ai_summary,
        emotions_json,
        topics_json,
        ai_insight,
        ai_status
    FROM journal_entries
    WHERE user_id = :user_id
    ORDER BY entry_date DESC, id DESC
    LIMIT :limit OFFSET :offset
");

$statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
$statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
$statement->bindValue(':offset', $offset, PDO::PARAM_INT);
$statement->execute();
$entries = $statement->fetchAll();

foreach ($entries as &$entry) {
    $entry['emotions'] = json_decode(
        $entry['emotions_json'] ?? '[]',
        true
    ) ?: [];

    $entry['topics'] = json_decode(
        $entry['topics_json'] ?? '[]',
        true
    ) ?: [];
}
unset($entry);
?>
<!doctype html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AI Journal</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="index.php">AI Journal</a>
        <nav>
            <a href="reports.php">振り返り</a>
            <a href="account.php">アカウント</a>
            <a href="logout.php">ログアウト</a>
        </nav>
    </div>
</header>

<main class="container">
    <?php if (isset($_GET['registered'])): ?>
        <div class="notice success">アカウントを作成しました。</div>
    <?php endif; ?>

    <?php if (isset($_GET['saved'])): ?>
        <div class="notice success">日記を保存しました。</div>
    <?php endif; ?>

    <?php if (isset($_GET['reanalyzed'])): ?>
        <div class="notice success">AIで再分析しました。</div>
    <?php endif; ?>

    <?php if (($_GET['ai'] ?? '') === 'completed' && !isset($_GET['reanalyzed'])): ?>
        <div class="notice success">Geminiの分析も保存しました。</div>
    <?php elseif (($_GET['ai'] ?? '') === 'failed'): ?>
        <div class="notice error">日記は保存されていますが、AI分析に失敗しました。</div>
    <?php elseif (($_GET['ai'] ?? '') === 'disabled'): ?>
        <div class="notice error">Gemini APIが有効になっていません。</div>
    <?php endif; ?>

    <?php if ($error !== null): ?>
        <div class="notice error"><?= e($error) ?></div>
    <?php endif; ?>

    <section class="card">
        <h1>今日の日記</h1>

        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <label>
                日付
                <input
                    type="date"
                    name="entry_date"
                    value="<?= e(date('Y-m-d')) ?>"
                    required
                >
            </label>

            <label>
                今日感じたこと・考えたこと
                <textarea
                    name="content"
                    placeholder="今日はどんな一日でしたか？"
                    required
                ></textarea>
            </label>

            <button type="submit">日記を保存してAI分析する</button>
        </form>

        <?php if (!ai_enabled()): ?>
            <p class="muted">
                app/gemini-config.phpにAPIキーを設定すると、AI分析が有効になります。
            </p>
        <?php endif; ?>
    </section>

    <section class="card">
        <h2>過去の日記</h2>

        <?php if ($entries === []): ?>
            <p class="muted">まだ日記はありません。</p>
        <?php else: ?>
            <?php foreach ($entries as $entry): ?>
                <article class="entry">
                    <div class="entry-head">
                        <strong><?= e((string)$entry['entry_date']) ?></strong>

                        <div class="entry-actions">
                            <?php if (ai_enabled()): ?>
                                <form method="post" action="reanalyze.php" class="inline-form">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="id" value="<?= (int)$entry['id'] ?>">
                                    <input type="hidden" name="page" value="<?= $page ?>">
                                    <button type="submit" class="button-link">AIで再分析</button>
                                </form>
                            <?php endif; ?>

                            <a href="journal.php?id=<?= (int)$entry['id'] ?>">編集・詳細</a>
                        </div>
                    </div>

                    <div class="entry-content"><?= nl2br(e((string)$entry['content'])) ?></div>

                    <?php if ($entry['ai_status'] === 'completed'): ?>
                        <details class="ai-details">
                            <summary>AIからの回答・分析を表示</summary>

                            <div class="ai-box">
                                <h3>AIからの回答</h3>
                                <p><?= nl2br(e((string)$entry['ai_reply'])) ?></p>

                                <h3>要約</h3>
                                <p><?= e((string)$entry['ai_summary']) ?></p>

                                <h3>感情</h3>
                                <?php if ($entry['emotions'] === []): ?>
                                    <p class="muted">明確な感情は読み取れませんでした。</p>
                                <?php else: ?>
                                    <div class="chips">
                                        <?php foreach ($entry['emotions'] as $emotion): ?>
                                            <span class="chip">
                                                <?= e((string)($emotion['name'] ?? '')) ?>
                                                <?= (int)($emotion['score'] ?? 0) ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <h3>話題</h3>
                                <div class="chips">
                                    <?php foreach ($entry['topics'] as $topic): ?>
                                        <span class="chip">#<?= e((string)$topic) ?></span>
                                    <?php endforeach; ?>
                                </div>

                                <h3>インサイト</h3>
                                <p><?= nl2br(e((string)$entry['ai_insight'])) ?></p>
                            </div>
                        </details>
                    <?php elseif ($entry['ai_status'] === 'failed'): ?>
                        <p class="muted">AI分析に失敗しました。「AIで再分析」をお試しください。</p>
                    <?php elseif (ai_enabled()): ?>
                        <p class="muted">AI分析は未完了です。</p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>

            <?php if ($totalPages > 1): ?>
                <nav class="pagination" aria-label="過去の日記のページ送り">
                    <?php if ($page > 1): ?>
                        <a class="page-link" href="?page=<?= $page - 1 ?>">前へ</a>
                    <?php endif; ?>

                    <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
                        <a
                            class="page-link<?= $pageNumber === $page ? ' current' : '' ?>"
                            href="?page=<?= $pageNumber ?>"
                            <?= $pageNumber === $page ? 'aria-current="page"' : '' ?>
                        >
                            <?= $pageNumber ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a class="page-link" href="?page=<?= $page + 1 ?>">次へ</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
