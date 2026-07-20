<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

$config = app_config();
$app = $config['app'] ?? [];

$operatorName = (string)(
    $app['operator_name']
    ?? 'TKG STUDIO'
);

$operatorUrl = (string)(
    $app['operator_url']
    ?? 'https://tkgstudio.com/'
);
?>
<!doctype html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >
    <title>利用規約 | AI Journal</title>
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
            <a href="login.php">ログイン</a>
            <a href="register.php">新規登録</a>
        </nav>
    </div>
</header>

<main class="container">
    <article class="card legal-document">
        <p class="eyebrow">Terms of Service</p>
        <h1>利用規約</h1>

        <p>
            本利用規約（以下「本規約」といいます。）は、
            <?= e($operatorName) ?>
            （以下「運営者」といいます。）が提供する
            AI Journal（以下「本サービス」といいます。）の
            利用条件を定めるものです。
        </p>

        <h2>1. 適用</h2>
        <p>
            利用者は、本規約およびプライバシーポリシーに
            同意したうえで本サービスを利用するものとします。
        </p>

        <h2>2. 年齢制限</h2>
        <p>
            本サービスを利用できるのは18歳以上の方に限ります。
        </p>

        <h2>3. アカウント</h2>
        <ul>
            <li>
                利用者は、正確な情報を登録し、
                自らの責任で認証情報を管理します。
            </li>
            <li>
                アカウントの不正利用に気付いた場合、
                速やかに運営者へ連絡するものとします。
            </li>
        </ul>

        <h2>4. 本サービスの位置付け</h2>
        <p>
            本サービスは、日記を通じて気持ちや考えを
            整理するためのセルフリフレクション支援サービスです。
            医療行為、診断、治療、カウンセリングまたは
            医療上の助言を提供するものではありません。
            心身に深刻な不調がある場合は、
            医療機関または専門の相談窓口へご相談ください。
        </p>

        <h2>5. AI生成内容</h2>
        <ul>
            <li>
                AIの回答には、誤り、不正確な内容、
                不適切な推測が含まれる可能性があります。
            </li>
            <li>
                利用者は、AIの回答を重要な判断の唯一の根拠として
                使用しないものとします。
            </li>
            <li>
                運営者は、AI生成内容の完全性、正確性、
                特定目的への適合性を保証しません。
            </li>
        </ul>

        <h2>6. 禁止事項</h2>
        <ul>
            <li>
                法令または公序良俗に反する行為
            </li>
            <li>
                第三者の権利またはプライバシーを侵害する行為
            </li>
            <li>
                本サービス、サーバーまたはAI APIへ
                過度な負荷を与える行為
            </li>
            <li>
                不正アクセス、脆弱性の悪用、
                セキュリティ機能の回避
            </li>
            <li>
                他者になりすます行為
            </li>
            <li>
                その他、運営者が不適切と判断する行為
            </li>
        </ul>

        <h2>7. 利用停止</h2>
        <p>
            利用者が本規約に違反した場合、
            運営者は事前通知なく利用を制限し、
            またはアカウントを停止・削除できるものとします。
        </p>

        <h2>8. 変更・中断・終了</h2>
        <p>
            運営者は、保守、障害、外部サービスの仕様変更、
            その他必要な場合に、本サービスの内容を変更、
            中断または終了できるものとします。
        </p>

        <h2>9. 退会</h2>
        <p>
            利用者は、アカウントページから退会できます。
            退会すると、アカウントに紐づく日記、
            AI分析および週次・月次レポートが削除されます。
            削除されたデータは原則として復元できません。
        </p>

        <h2>10. 免責</h2>
        <p>
            運営者は、故意または重過失がある場合を除き、
            本サービスの利用または利用不能によって生じた損害について、
            法令で認められる範囲で責任を負いません。
        </p>

        <h2>11. 規約の変更</h2>
        <p>
            本規約を変更する場合、
            本サービス上で公表します。
        </p>

        <h2>12. 準拠法・管轄</h2>
        <p>
            本規約は日本法に準拠します。
            本サービスに関する紛争については、
            東京地方裁判所を第一審の専属的合意管轄裁判所とします。
        </p>

        <h2>13. お問い合わせ</h2>
        <p>
            運営者：
            <?= e($operatorName) ?><br>
            連絡先：
            <a
                href="<?= e($operatorUrl) ?>"
                target="_blank"
                rel="noopener"
            ><?= e($operatorUrl) ?></a>
        </p>

        <p class="legal-date">
            制定日：2026年7月20日<br>
            バージョン：2026-07-20
        </p>
    </article>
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
