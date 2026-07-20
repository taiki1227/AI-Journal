<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/report-ai.php';

$userId = require_login();
$error = null;

$today = new DateTimeImmutable('today');

$weekStart = $today->modify('monday this week');
$weekEnd = $weekStart->modify('+6 days');

$monthStart = $today->modify('first day of this month');
$monthEnd = $today->modify('last day of this month');

/**
 * 期間内の日記を取得します。
 *
 * @return array<int,array<string,mixed>>
 */
function report_source_entries(
    int $userId,
    string $startDate,
    string $endDate
): array {
    $statement = db()->prepare("
        SELECT
            entry_date,
            content,
            ai_summary,
            emotions_json,
            topics_json,
            ai_insight
        FROM journal_entries
        WHERE user_id = :user_id
          AND entry_date BETWEEN :start_date AND :end_date
        ORDER BY entry_date ASC
    ");

    $statement->execute([
        'user_id' => $userId,
        'start_date' => $startDate,
        'end_date' => $endDate,
    ]);

    $rows = $statement->fetchAll();
    $entries = [];

    foreach ($rows as $row) {
        $content = trim((string)$row['content']);

        if (function_exists('mb_strimwidth')) {
            $content = mb_strimwidth(
                $content,
                0,
                1200,
                '…',
                'UTF-8'
            );
        }

        $entries[] = [
            'date' => (string)$row['entry_date'],
            'content' => $content,
            'daily_summary' =>
                (string)($row['ai_summary'] ?? ''),
            'emotions' => json_decode(
                $row['emotions_json'] ?? '[]',
                true
            ) ?: [],
            'topics' => json_decode(
                $row['topics_json'] ?? '[]',
                true
            ) ?: [],
            'daily_insight' =>
                (string)($row['ai_insight'] ?? ''),
        ];
    }

    return $entries;
}

/**
 * 前回レポートをAI比較用の配列に変換します。
 *
 * @param array<string,mixed>|false $report
 * @return array<string,mixed>|null
 */
function previous_report_data(array|false $report): ?array
{
    if ($report === false) {
        return null;
    }

    return [
        'summary' => (string)($report['ai_summary'] ?? ''),
        'emotions' => json_decode(
            $report['emotions_json'] ?? '[]',
            true
        ) ?: [],
        'topics' => json_decode(
            $report['topics_json'] ?? '[]',
            true
        ) ?: [],
        'insights' => json_decode(
            $report['insights_json'] ?? '[]',
            true
        ) ?: [],
    ];
}

/**
 * JSON配列を安全に読み込みます。
 *
 * @return array<int,mixed>
 */
function report_json_array(mixed $json): array
{
    if (!is_string($json) || $json === '') {
        return [];
    }

    $decoded = json_decode($json, true);

    return is_array($decoded) ? $decoded : [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $reportType = (string)($_POST['report_type'] ?? '');

    try {
        if (!ai_enabled()) {
            throw new RuntimeException(
                'Gemini APIが有効になっていません。'
            );
        }

        if ($reportType === 'weekly') {
            $start = $weekStart;
            $end = $weekEnd;
            $previousStart = $weekStart->modify('-7 days');

            $entries = report_source_entries(
                $userId,
                $start->format('Y-m-d'),
                $end->format('Y-m-d')
            );

            if ($entries === []) {
                throw new RuntimeException(
                    '今週の日記がまだありません。'
                );
            }

            $previousStatement = db()->prepare("
                SELECT *
                FROM weekly_reports
                WHERE user_id = :user_id
                  AND week_start_date = :start_date
                LIMIT 1
            ");

            $previousStatement->execute([
                'user_id' => $userId,
                'start_date' =>
                    $previousStart->format('Y-m-d'),
            ]);

            $analysis = analyze_period_report(
                $entries,
                'weekly',
                $start->format('Y-m-d'),
                $end->format('Y-m-d'),
                previous_report_data(
                    $previousStatement->fetch()
                )
            );

            $statement = db()->prepare("
                INSERT INTO weekly_reports (
                    user_id,
                    week_start_date,
                    week_end_date,
                    ai_summary,
                    emotions_json,
                    topics_json,
                    insights_json,
                    change_from_previous_week,
                    source_entry_count,
                    ai_status
                ) VALUES (
                    :user_id,
                    :start_date,
                    :end_date,
                    :summary,
                    :emotions,
                    :topics,
                    :insights,
                    :change_text,
                    :entry_count,
                    'completed'
                )
                ON DUPLICATE KEY UPDATE
                    week_end_date = VALUES(week_end_date),
                    ai_summary = VALUES(ai_summary),
                    emotions_json = VALUES(emotions_json),
                    topics_json = VALUES(topics_json),
                    insights_json = VALUES(insights_json),
                    change_from_previous_week =
                        VALUES(change_from_previous_week),
                    source_entry_count =
                        VALUES(source_entry_count),
                    ai_status = 'completed',
                    updated_at = CURRENT_TIMESTAMP
            ");

            $statement->execute([
                'user_id' => $userId,
                'start_date' => $start->format('Y-m-d'),
                'end_date' => $end->format('Y-m-d'),
                'summary' => $analysis['summary'],
                'emotions' => json_encode(
                    $analysis['emotions'],
                    JSON_UNESCAPED_UNICODE
                    | JSON_THROW_ON_ERROR
                ),
                'topics' => json_encode(
                    $analysis['topics'],
                    JSON_UNESCAPED_UNICODE
                    | JSON_THROW_ON_ERROR
                ),
                'insights' => json_encode(
                    $analysis['insights'],
                    JSON_UNESCAPED_UNICODE
                    | JSON_THROW_ON_ERROR
                ),
                'change_text' => $analysis['change'],
                'entry_count' => count($entries),
            ]);

            redirect('reports.php?generated=weekly');
        }

        if ($reportType === 'monthly') {
            $start = $monthStart;
            $end = $monthEnd;
            $previousStart =
                $monthStart->modify('first day of previous month');

            $entries = report_source_entries(
                $userId,
                $start->format('Y-m-d'),
                $end->format('Y-m-d')
            );

            if ($entries === []) {
                throw new RuntimeException(
                    '今月の日記がまだありません。'
                );
            }

            $previousStatement = db()->prepare("
                SELECT *
                FROM monthly_reports
                WHERE user_id = :user_id
                  AND month_start_date = :start_date
                LIMIT 1
            ");

            $previousStatement->execute([
                'user_id' => $userId,
                'start_date' =>
                    $previousStart->format('Y-m-d'),
            ]);

            $analysis = analyze_period_report(
                $entries,
                'monthly',
                $start->format('Y-m-d'),
                $end->format('Y-m-d'),
                previous_report_data(
                    $previousStatement->fetch()
                )
            );

            $statement = db()->prepare("
                INSERT INTO monthly_reports (
                    user_id,
                    month_start_date,
                    month_end_date,
                    ai_summary,
                    emotions_json,
                    topics_json,
                    insights_json,
                    change_from_previous_month,
                    source_entry_count,
                    ai_status
                ) VALUES (
                    :user_id,
                    :start_date,
                    :end_date,
                    :summary,
                    :emotions,
                    :topics,
                    :insights,
                    :change_text,
                    :entry_count,
                    'completed'
                )
                ON DUPLICATE KEY UPDATE
                    month_end_date = VALUES(month_end_date),
                    ai_summary = VALUES(ai_summary),
                    emotions_json = VALUES(emotions_json),
                    topics_json = VALUES(topics_json),
                    insights_json = VALUES(insights_json),
                    change_from_previous_month =
                        VALUES(change_from_previous_month),
                    source_entry_count =
                        VALUES(source_entry_count),
                    ai_status = 'completed',
                    updated_at = CURRENT_TIMESTAMP
            ");

            $statement->execute([
                'user_id' => $userId,
                'start_date' => $start->format('Y-m-d'),
                'end_date' => $end->format('Y-m-d'),
                'summary' => $analysis['summary'],
                'emotions' => json_encode(
                    $analysis['emotions'],
                    JSON_UNESCAPED_UNICODE
                    | JSON_THROW_ON_ERROR
                ),
                'topics' => json_encode(
                    $analysis['topics'],
                    JSON_UNESCAPED_UNICODE
                    | JSON_THROW_ON_ERROR
                ),
                'insights' => json_encode(
                    $analysis['insights'],
                    JSON_UNESCAPED_UNICODE
                    | JSON_THROW_ON_ERROR
                ),
                'change_text' => $analysis['change'],
                'entry_count' => count($entries),
            ]);

            redirect('reports.php?generated=monthly');
        }

        throw new RuntimeException(
            '生成するレポートを選択してください。'
        );
    } catch (Throwable $exception) {
        error_log($exception->getMessage());
        $error = $exception->getMessage();
    }
}

$weeklyEntries = report_source_entries(
    $userId,
    $weekStart->format('Y-m-d'),
    $weekEnd->format('Y-m-d')
);

$monthlyEntries = report_source_entries(
    $userId,
    $monthStart->format('Y-m-d'),
    $monthEnd->format('Y-m-d')
);

$weekly = db()->prepare("
    SELECT *
    FROM weekly_reports
    WHERE user_id = :user_id
    ORDER BY week_start_date DESC
    LIMIT 12
");

$weekly->execute(['user_id' => $userId]);
$weeklyReports = $weekly->fetchAll();

$monthly = db()->prepare("
    SELECT *
    FROM monthly_reports
    WHERE user_id = :user_id
    ORDER BY month_start_date DESC
    LIMIT 12
");

$monthly->execute(['user_id' => $userId]);
$monthlyReports = $monthly->fetchAll();

$currentWeekExists = false;

foreach ($weeklyReports as $report) {
    if (
        (string)$report['week_start_date']
        === $weekStart->format('Y-m-d')
    ) {
        $currentWeekExists = true;
        break;
    }
}

$currentMonthExists = false;

foreach ($monthlyReports as $report) {
    if (
        (string)$report['month_start_date']
        === $monthStart->format('Y-m-d')
    ) {
        $currentMonthExists = true;
        break;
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
    <title>振り返り</title>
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

<main class="container">
    <?php if (($_GET['generated'] ?? '') === 'weekly'): ?>
        <div class="notice success">
            今週の振り返りを生成しました。
        </div>
    <?php elseif (($_GET['generated'] ?? '') === 'monthly'): ?>
        <div class="notice success">
            今月の振り返りを生成しました。
        </div>
    <?php endif; ?>

    <?php if ($error !== null): ?>
        <div class="notice error"><?= e($error) ?></div>
    <?php endif; ?>

    <section class="card">
        <h1>振り返り</h1>
        <p class="muted">
            日々の日記をもとに、Geminiが期間全体の感情・話題・
            インサイトを整理します。レポートは何度でも再生成できます。
        </p>
    </section>

    <div class="report-grid">
        <section class="card report-generator">
            <div>
                <p class="report-label">今週</p>
                <h2>
                    <?= e($weekStart->format('Y-m-d')) ?>
                    〜
                    <?= e($weekEnd->format('Y-m-d')) ?>
                </h2>
                <p class="muted">
                    日記 <?= count($weeklyEntries) ?> 件
                </p>
            </div>

            <form method="post">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e(csrf_token()) ?>"
                >
                <input
                    type="hidden"
                    name="report_type"
                    value="weekly"
                >
                <button
                    type="submit"
                    class="report-button"
                    <?= $weeklyEntries === [] ? 'disabled' : '' ?>
                >
                    <?= $currentWeekExists
                        ? '今週を再生成'
                        : '今週を生成' ?>
                </button>
            </form>
        </section>

        <section class="card report-generator">
            <div>
                <p class="report-label">今月</p>
                <h2>
                    <?= e($monthStart->format('Y-m-d')) ?>
                    〜
                    <?= e($monthEnd->format('Y-m-d')) ?>
                </h2>
                <p class="muted">
                    日記 <?= count($monthlyEntries) ?> 件
                </p>
            </div>

            <form method="post">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e(csrf_token()) ?>"
                >
                <input
                    type="hidden"
                    name="report_type"
                    value="monthly"
                >
                <button
                    type="submit"
                    class="report-button"
                    <?= $monthlyEntries === [] ? 'disabled' : '' ?>
                >
                    <?= $currentMonthExists
                        ? '今月を再生成'
                        : '今月を生成' ?>
                </button>
            </form>
        </section>
    </div>

    <section class="card">
        <h2>週次レポート</h2>

        <?php if ($weeklyReports === []): ?>
            <p class="muted">
                今週の日記が1件以上あれば、上のボタンから生成できます。
            </p>
        <?php else: ?>
            <?php foreach ($weeklyReports as $report): ?>
                <?php
                $emotions = report_json_array(
                    $report['emotions_json'] ?? null
                );
                $topics = report_json_array(
                    $report['topics_json'] ?? null
                );
                $insights = report_json_array(
                    $report['insights_json'] ?? null
                );
                ?>
                <article class="report-item">
                    <div class="report-item-head">
                        <strong>
                            <?= e((string)$report['week_start_date']) ?>
                            〜
                            <?= e((string)$report['week_end_date']) ?>
                        </strong>
                        <span class="report-count">
                            日記
                            <?= (int)$report['source_entry_count'] ?>
                            件
                        </span>
                    </div>

                    <p>
                        <?= nl2br(
                            e((string)$report['ai_summary'])
                        ) ?>
                    </p>

                    <details class="report-details">
                        <summary>分析の詳細を表示</summary>

                        <div class="report-detail-content">
                            <?php if ($emotions !== []): ?>
                                <h3>感情</h3>
                                <div class="chips">
                                    <?php foreach ($emotions as $emotion): ?>
                                        <span class="chip">
                                            <?= e(
                                                (string)($emotion['name'] ?? '')
                                            ) ?>
                                            <?= (int)($emotion['score'] ?? 0) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($topics !== []): ?>
                                <h3>話題</h3>
                                <div class="chips">
                                    <?php foreach ($topics as $topic): ?>
                                        <span class="chip">
                                            #<?= e((string)$topic) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($insights !== []): ?>
                                <h3>インサイト</h3>
                                <ul>
                                    <?php foreach ($insights as $insight): ?>
                                        <li><?= e((string)$insight) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>

                            <h3>前週との変化</h3>
                            <p>
                                <?= nl2br(
                                    e(
                                        (string)$report[
                                            'change_from_previous_week'
                                        ]
                                    )
                                ) ?>
                            </p>
                        </div>
                    </details>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <section class="card">
        <h2>月次レポート</h2>

        <?php if ($monthlyReports === []): ?>
            <p class="muted">
                今月の日記が1件以上あれば、上のボタンから生成できます。
            </p>
        <?php else: ?>
            <?php foreach ($monthlyReports as $report): ?>
                <?php
                $emotions = report_json_array(
                    $report['emotions_json'] ?? null
                );
                $topics = report_json_array(
                    $report['topics_json'] ?? null
                );
                $insights = report_json_array(
                    $report['insights_json'] ?? null
                );
                ?>
                <article class="report-item">
                    <div class="report-item-head">
                        <strong>
                            <?= e((string)$report['month_start_date']) ?>
                            〜
                            <?= e((string)$report['month_end_date']) ?>
                        </strong>
                        <span class="report-count">
                            日記
                            <?= (int)$report['source_entry_count'] ?>
                            件
                        </span>
                    </div>

                    <p>
                        <?= nl2br(
                            e((string)$report['ai_summary'])
                        ) ?>
                    </p>

                    <details class="report-details">
                        <summary>分析の詳細を表示</summary>

                        <div class="report-detail-content">
                            <?php if ($emotions !== []): ?>
                                <h3>感情</h3>
                                <div class="chips">
                                    <?php foreach ($emotions as $emotion): ?>
                                        <span class="chip">
                                            <?= e(
                                                (string)($emotion['name'] ?? '')
                                            ) ?>
                                            <?= (int)($emotion['score'] ?? 0) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($topics !== []): ?>
                                <h3>話題</h3>
                                <div class="chips">
                                    <?php foreach ($topics as $topic): ?>
                                        <span class="chip">
                                            #<?= e((string)$topic) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($insights !== []): ?>
                                <h3>インサイト</h3>
                                <ul>
                                    <?php foreach ($insights as $insight): ?>
                                        <li><?= e((string)$insight) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>

                            <h3>前月との変化</h3>
                            <p>
                                <?= nl2br(
                                    e(
                                        (string)$report[
                                            'change_from_previous_month'
                                        ]
                                    )
                                ) ?>
                            </p>
                        </div>
                    </details>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
