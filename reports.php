<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

$userId = require_login();

$weekly = db()->prepare("
    SELECT *
    FROM weekly_reports
    WHERE user_id = :user_id
    ORDER BY week_start_date DESC
");

$weekly->execute(['user_id' => $userId]);
$weeklyReports = $weekly->fetchAll();

$monthly = db()->prepare("
    SELECT *
    FROM monthly_reports
    WHERE user_id = :user_id
    ORDER BY month_start_date DESC
");

$monthly->execute(['user_id' => $userId]);
$monthlyReports = $monthly->fetchAll();
?>
<!doctype html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>振り返り</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="index.php">AI Journal</a>
        <nav>
            <a href="index.php">日記</a>
            <a href="logout.php">ログアウト</a>
        </nav>
    </div>
</header>

<main class="container">
    <section class="card">
        <h1>振り返り</h1>
        <p class="muted">
            週次・月次レポートは、Gemini APIを追加したあとに生成します。
            テーブルと表示枠は準備済みです。
        </p>
    </section>

    <section class="card">
        <h2>週次レポート</h2>
        <?php if ($weeklyReports === []): ?>
            <p class="muted">まだ週次レポートはありません。</p>
        <?php else: ?>
            <?php foreach ($weeklyReports as $report): ?>
                <article class="entry">
                    <strong>
                        <?= e((string)$report['week_start_date']) ?>
                        〜
                        <?= e((string)$report['week_end_date']) ?>
                    </strong>
                    <p><?= nl2br(e((string)$report['ai_summary'])) ?></p>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <section class="card">
        <h2>月次レポート</h2>
        <?php if ($monthlyReports === []): ?>
            <p class="muted">まだ月次レポートはありません。</p>
        <?php else: ?>
            <?php foreach ($monthlyReports as $report): ?>
                <article class="entry">
                    <strong>
                        <?= e((string)$report['month_start_date']) ?>
                        〜
                        <?= e((string)$report['month_end_date']) ?>
                    </strong>
                    <p><?= nl2br(e((string)$report['ai_summary'])) ?></p>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
