AI Journal 内部ファイル名整理＋拡張子なしURL対応

変更内容
1. app/account.php の実処理を app/account_service.php へ移動
2. 以下5ファイルの require を account_service.php に変更
   - login.php
   - register.php
   - forgot_password.php
   - reset_password.php
   - account.php
3. app/account.php は移行事故を防ぐ互換用の短いファイルに変更
4. .htaccess を追加し、PHP拡張子のないURLへ統一
5. ヘッダー、フッター、フォーム、redirect() のリンクも拡張子なしへ変更

アップロード
ZIPの中身を public_html へフォルダ構成のまま上書きしてください。
.htaccess はドットで始まる隠しファイルなので、アップロード漏れに注意してください。

変更後の主なURL
https://journal.tkgstudio.com/
https://journal.tkgstudio.com/login
https://journal.tkgstudio.com/register
https://journal.tkgstudio.com/reports
https://journal.tkgstudio.com/account
https://journal.tkgstudio.com/privacy
https://journal.tkgstudio.com/terms
https://journal.tkgstudio.com/forgot-password

確認後
app/account.php は互換用です。全画面が動くことを確認した後なら削除できます。

リダイレクト
現在は検証しやすいように R=302（一時リダイレクト）です。
本番で安定後、.htaccess の R=302 を R=301 に変えると恒久リダイレクトになります。
