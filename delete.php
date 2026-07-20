<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

$userId = require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('許可されていない操作です。');
}

verify_csrf();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    redirect('index.php');
}

$statement = db()->prepare("
    DELETE FROM journal_entries
    WHERE id = :id
      AND user_id = :user_id
");

$statement->execute([
    'id' => $id,
    'user_id' => $userId,
]);

redirect('index.php');
