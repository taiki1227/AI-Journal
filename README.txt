AI Journal レイアウト緊急修正版

原因:
サーバーでは古い index.php / register.php / assets/style.css が表示されており、
共通ヘッダー・フッター用のPHPと新しいチェックボックスCSSが反映されていません。

public_html に、ZIP内の構成を保ったまま次の6ファイルを必ず上書きしてください。

index.php
login.php
register.php
app/header.php
app/footer.php
assets/style.css

重要:
・ai-journal-layout-hotfix という親フォルダ自体を置くのではなく、
  その中身を public_html へ置きます。
・アップロード後、ブラウザで Ctrl + F5 を押してください。
・index.php のHTMLソースに
  AI-JOURNAL-SHARED-LAYOUT-V2
  があれば新しい共通レイアウトが読み込まれています。
