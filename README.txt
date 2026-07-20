AI Journal スターター

【できること】
・ログイン
・日記の登録、一覧、編集、削除
・ユーザーごとに日記を分離
・週次、月次レポート用テーブルと表示ページ
・Gemini APIを後から追加できる構成

【設置手順】
1. ZIPを解凍し、中身を journal.tkgstudio.com/public_html にアップロード
2. app/config.php のDB情報を書き換える
3. https://journal.tkgstudio.com/install.php を開く
4. 名前、メールアドレス、パスワードを登録する
5. ログインできたら install.php を削除する
6. 以前の gemini.php / gemini-config.php は不要なので削除してよい

【AIを後から追加する場所】
・app/config.php の ai_enabled を true にする
・app/ai.php の analyze_journal() にGemini API処理を入れる

【重要】
・app/config.phpにはDBパスワードが入る
・appフォルダにはアクセス拒否用の.htaccessを同梱
・公開後は必ずinstall.phpを削除
