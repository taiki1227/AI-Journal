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
    <title>プライバシーポリシー | AI Journal</title>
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
        <p class="eyebrow">Privacy Policy</p>
        <h1>プライバシーポリシー</h1>

        <p>
            <?= e($operatorName) ?>
            （以下「運営者」といいます。）は、
            AI Journal（以下「本サービス」といいます。）における
            利用者情報を、以下の方針に基づき取り扱います。
        </p>

        <h2>1. 取得する情報</h2>
        <ul>
            <li>
                名前、メールアドレス、パスワードのハッシュ値
            </li>
            <li>
                利用者が入力した日記本文
            </li>
            <li>
                AIが生成した回答、要約、感情、話題、
                インサイト、週次・月次レポート
            </li>
            <li>
                ログイン、エラー、不正利用防止に必要な技術情報
            </li>
        </ul>

        <h2>2. 利用目的</h2>
        <ul>
            <li>
                本人認証およびアカウント管理
            </li>
            <li>
                日記の保存、表示、編集および削除
            </li>
            <li>
                AIによる日記分析と振り返りの提供
            </li>
            <li>
                パスワード再設定メールの送信
            </li>
            <li>
                障害対応、セキュリティ確保、不正利用防止
            </li>
            <li>
                本サービスの改善
            </li>
        </ul>

        <h2>3. センシティブな情報</h2>
        <p>
            日記には、健康状態、病歴、心身の状態、
            人間関係その他の慎重な取扱いを要する情報が
            含まれる可能性があります。
            利用者は、本ポリシーを確認したうえで、
            自らの意思により情報を入力するものとします。
        </p>

        <h2>4. Gemini APIへの送信</h2>
        <p>
            本サービスは、日記の分析にGoogle LLCが提供する
            Gemini APIを利用します。
            AI分析を実行する際、日記本文および分析に必要な情報を
            Gemini APIへ送信します。
            送信されたデータは、Googleの規約および
            利用中のAPI契約・設定に従って取り扱われます。
        </p>

        <h2>5. 第三者提供・委託</h2>
        <p>
            運営者は、法令に基づく場合を除き、
            利用者の同意なく個人データを第三者へ販売しません。
            サーバー、メール送信、AI分析等の提供に必要な範囲で、
            外部サービス事業者へ取扱いを委託する場合があります。
        </p>

        <h2>6. 保存期間と削除</h2>
        <p>
            利用者は、日記を個別に削除できるほか、
            アカウントページから退会し、
            アカウントに紐づく日記、レポートおよび
            AI分析データを削除できます。
            法令上の保存義務がある場合や、
            セキュリティ上必要な最小限のログを除き、
            利用目的を達成するために不要となった情報は
            適切に削除します。
        </p>

        <h2>7. 安全管理措置</h2>
        <p>
            運営者は、HTTPS通信、パスワードのハッシュ化、
            アクセス制御、CSRF対策、SQLのパラメータ化等を用い、
            情報の漏えい、滅失、毀損および不正アクセスの
            防止に努めます。
        </p>

        <h2>8. 利用者の権利</h2>
        <p>
            利用者は、本サービス上で自己の日記を閲覧、編集、
            削除でき、退会によりアカウントに紐づくデータの
            削除を求めることができます。
        </p>

        <h2>9. 18歳未満の利用</h2>
        <p>
            本サービスは18歳未満の方を対象としていません。
        </p>

        <h2>10. 改定</h2>
        <p>
            本ポリシーを変更する場合、
            本サービス上で公表します。
        </p>

        <h2>11. お問い合わせ</h2>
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
            バージョン：
            2026-07-20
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
