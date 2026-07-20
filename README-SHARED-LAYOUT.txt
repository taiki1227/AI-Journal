AI Journal 共通レイアウト化アップデート

今回の修正
・app/header.php を新規作成
・app/footer.php を新規作成
・全主要ページで共通ヘッダー／フッターをinclude
・ページごとのタイトル、ナビゲーション、アクティブ表示を変数で制御
・CSS URLへバージョンを付与し、古いCSSキャッシュを回避

上書き・追加対象
app/header.php
app/footer.php
assets/style.css
index.php
reports.php
journal.php
account.php
login.php
register.php
forgot_password.php
reset_password.php
privacy.php
terms.php

今後ヘッダーやフッターを変更する場合は、基本的に
app/header.php
app/footer.php
assets/style.css
だけを編集します。
