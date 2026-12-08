# 予定画像からの手動スケジュール一括登録

X に上がる「週間／月間スケジュール画像」の内容を、Claude Code に伝えて本番 DB の
`manual_schedules` に直接登録する運用メモ。画面から1件ずつ入れるより圧倒的に早い。

## 画面からのまとめて登録（2026-12-07〜、テキストのみ）

ログインユーザーは、カレンダー右上の「🤖 まとめて登録」から告知文を貼って登録できる。

- 読み取りは各ユーザーが自分で登録した Claude API キー（☰ メニュー →「Claude API キー」）で行う。
  モデルは Claude Haiku 5.5 固定、費用はそのキーの持ち主に掛かる（1 回 1 円未満が目安）。
- キーは `users.anthropic_api_key` に暗号化して保存（APP_KEY で復号）。APP_KEY を変えると読めなくなり、
  画面上は「未登録」に戻るので、各自が登録し直す。
- 読み取り結果（`POST /api/manual-schedules/extract`）は保存しない。確認画面でチェックした行だけを、
  通常の `POST /api/manual-schedules` で 1 件ずつ登録する（過去日時の検証・ActivityLog は通常と同じ）。
- 画像には未対応。画像の告知は下の Claude Code 経由のやり方で。

## 今のやり方（2026-12-01 時点）

1. 画像の内容を Claude Code に伝える（読み上げ or 画像をそのまま貼る）。
2. Claude が本番で確認する:
   - 対象チャンネル（`channels` の name / handle で特定。音声入力の誤変換に注意 例: 「早まるチューン」→ 隼丸ちゅん）
   - 同じ枠が YouTube 予約として既に `streams` にないか（あればスキップ）
3. 不明点（時刻なし → 終日にするか等）を確認してから、`php artisan tinker` で
   `ManualSchedule::create` + `ActivityLog::record` を実行し、読み戻して確認。

登録ルール:

- `user_id` は管理者（id=1）。時刻は JST で受け取り UTC で保存。
- 時刻なしは `is_all_day = true`、`scheduled_at` = その日の JST 0:00。
- `platform` は null（YouTube 等の実配信が見つかれば自動で置き換わる）。TikTok だけ `tiktok`。
- 過去日時の検証は API 側にしかないので、tinker では自分で気をつける。

## ハマりどころ

- tinker に `use App\Models\ManualSchedule;` を書くと、tinker のエイリアスと衝突して
  `Cannot use ... because the name is already in use` で落ちる。完全修飾名（`\App\Models\...`）で書く。
- ssh 越しの `--execute='...'` はクォートが辛い。`php artisan tinker <<'EOF' ... EOF` で標準入力に流す方が楽。

## 改善アイデア

優先度順。どれも「毎回素組み」で困ってはいないので、必要になったら。

1. **画像をそのまま貼る** — 読み上げなくても Claude は画像を読める。誤変換（チャンネル名・作品名）も減る。
   コード変更ゼロで一番効く。
2. **artisan コマンド `schedules:import`** — JSON/YAML を受けて一括登録する。
   ```
   php artisan schedules:import --channel=@pettyputty_cute <<'EOF'
   2026-12-01 ゲーム
   2026-12-02 20:00 縦型配信 雑談
   EOF
   ```
   - 時刻なし行は終日、ActivityLog も自動、`--dry-run` で確認表示
   - 既存の `streams` / `manual_schedules` と同日同時刻の重複を警告
   - 素組みでの事故（エイリアス衝突・UTC 変換忘れ・ログ漏れ）がなくなる
3. **管理画面に「まとめて貼り付け」欄** — 上の書式のテキストを貼ってプレビュー→登録。
   Claude を介さず誰でも入れられるようになるが、作る手間は一番大きい。
4. **X の画像を自動取得して OCR** — 夢はあるが、画像の形式がメンバーごとにバラバラで精度とコストが見合わない。現状は見送り。
