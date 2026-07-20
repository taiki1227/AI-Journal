<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/ai.php';

$userId = require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('許可されていない操作です。');
}

verify_csrf();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$returnPage = filter_input(INPUT_POST, 'page', FILTER_VALIDATE_INT) ?: 1;
$returnPage = max(1, $returnPage);

if (!$id) {
    redirect('index.php?page=' . $returnPage);
}

if (!ai_enabled()) {
    redirect('index.php?page=' . $returnPage . '&ai=disabled');
}

$statement = db()->prepare("
    SELECT id, content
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

$statement = db()->prepare("
    UPDATE journal_entries
    SET ai_status = 'pending', updated_at = CURRENT_TIMESTAMP
    WHERE id = :id AND user_id = :user_id
");
$statement->execute([
    'id' => $id,
    'user_id' => $userId,
]);

try {
    $analysis = analyze_journal((string)$entry['content']);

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
        WHERE id = :id
          AND user_id = :user_id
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
        'id' => $id,
        'user_id' => $userId,
    ]);

    redirect(
        'index.php?page=' . $returnPage
        . '&reanalyzed=1&ai=completed'
    );
} catch (Throwable $exception) {
    error_log($exception->getMessage());

    $statement = db()->prepare("
        UPDATE journal_entries
        SET ai_status = 'failed', updated_at = CURRENT_TIMESTAMP
        WHERE id = :id AND user_id = :user_id
    ");
    $statement->execute([
        'id' => $id,
        'user_id' => $userId,
    ]);

    redirect('index.php?page=' . $returnPage . '&ai=failed');
}
