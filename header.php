<?php

declare(strict_types=1);

$pageTitle = isset($pageTitle) && is_string($pageTitle)
    ? $pageTitle
    : 'AI Journal';

$layoutType = isset($layoutType) && is_string($layoutType)
    ? $layoutType
    : 'app';

$activeNav = isset($activeNav) && is_string($activeNav)
    ? $activeNav
    : '';

$bodyClass = isset($bodyClass) && is_string($bodyClass)
    ? trim($bodyClass)
    : '';

$headerAction = isset($headerAction) && is_array($headerAction)
    ? $headerAction
    : null;

$isLoggedIn = current_user_id() !== null;

if ($layoutType === 'legal') {
    $layoutType = $isLoggedIn ? 'app' : 'guest';
}

$brandHref = $isLoggedIn ? 'index.php' : 'login.php';
$fullTitle = $pageTitle === 'AI Journal'
    ? 'AI Journal'
    : $pageTitle . ' | AI Journal';

$bodyClasses = trim('app-shell ' . $bodyClass);
$assetVersion = '20260720-register-align-3';
?>
<!doctype html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >
    <title><?= e($fullTitle) ?></title>
    <link
        rel="stylesheet"
        href="assets/style.css?v=<?= e($assetVersion) ?>"
    >
</head>
<body class="<?= e($bodyClasses) ?>">
<!-- AI-JOURNAL-SHARED-LAYOUT-V2 -->
<header class="site-header">
    <div class="header-inner">
        <a
            class="brand"
            href="<?= e($brandHref) ?>"
            aria-label="AI Journal ホーム"
        >
            <span class="brand-title">AI Journal</span>
            <span class="brand-subcopy">
                AIと一緒に、気持ちと思考をやさしく整理する
            </span>
        </a>

        <?php if ($layoutType === 'app'): ?>
            <nav class="app-nav" aria-label="メインナビゲーション">
                <a
                    href="index.php"
                    class="<?= $activeNav === 'journal' ? 'active' : '' ?>"
                    <?= $activeNav === 'journal' ? 'aria-current="page"' : '' ?>
                >日記</a>
                <a
                    href="reports.php"
                    class="<?= $activeNav === 'reports' ? 'active' : '' ?>"
                    <?= $activeNav === 'reports' ? 'aria-current="page"' : '' ?>
                >振り返り</a>
                <a
                    href="account.php"
                    class="<?= $activeNav === 'account' ? 'active' : '' ?>"
                    <?= $activeNav === 'account' ? 'aria-current="page"' : '' ?>
                >アカウント</a>
                <a href="logout.php">ログアウト</a>
            </nav>
        <?php elseif ($layoutType === 'guest'): ?>
            <nav class="guest-nav" aria-label="アカウントナビゲーション">
                <a href="login.php">ログイン</a>
                <a class="header-action" href="register.php">新規登録</a>
            </nav>
        <?php elseif ($layoutType === 'auth' && $headerAction !== null): ?>
            <a
                class="header-action"
                href="<?= e((string)($headerAction['href'] ?? 'login.php')) ?>"
            ><?= e((string)($headerAction['label'] ?? 'ログイン')) ?></a>
        <?php endif; ?>
    </div>
</header>
