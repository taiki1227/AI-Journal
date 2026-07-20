AI Journal 一般公開向けアカウント機能アップデート

実装内容
・新規登録
・18歳以上確認
・利用規約／プライバシーポリシー同意記録
・パスワード再設定メール
・退会／アカウントと全データ削除
・プライバシーポリシー
・利用規約
・既存usersテーブルの自動マイグレーション
・日記画面、振り返り画面、編集画面からアカウントページへ移動

アップロード
ZIPのフォルダ構成を保ったまま、public_htmlへ上書き・追加してください。

主な追加ファイル
app/account.php
register.php
forgot_password.php
reset_password.php
account.php
privacy.php
terms.php

主な上書きファイル
login.php
index.php
reports.php
journal.php
install.php
assets/style.css

DB
手動SQLは不要です。
register.php、login.php、account.php等へアクセスすると、usersテーブルに以下が不足している場合のみ自動追加します。

reset_token_hash
reset_token_expires_at
reset_requested_at
age_confirmed_at
terms_accepted_at
terms_version
privacy_version

メール設定
app/config.phpへ設定を追加しなくても、最初はPHPのmail()で送信を試みます。
送信元やSMTPを明示する場合はconfig.example.phpのapp項目を、秘密情報を含むapp/config.phpへ反映してください。

公開前の確認
1. 新規登録できる
2. 重複メールで登録できない
3. ログインできる
4. パスワード再設定メールが実際に届く
5. メール内URLから1時間以内にパスワード変更できる
6. 退会後に日記・週次・月次レポートが消える
7. privacy.phpとterms.phpの運営者名・問い合わせ先を確認
8. Gemini APIを一般公開に適した課金設定済みプロジェクトで利用
9. 実際の運用に合わせ、規約とポリシーを専門家へ確認

GitHub
app/config.phpとapp/gemini-config.phpは引き続き.gitignoreで除外してください。
