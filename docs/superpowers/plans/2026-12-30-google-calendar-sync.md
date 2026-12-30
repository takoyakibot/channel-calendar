# Google カレンダー連携 Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** 配信予定をグループごとの公開 Google カレンダーに同期し、誰でも追加できるようにする。

**Architecture:** `calendars:sync`（5分ごと）が DB の予定と対応表を比べ、差分だけを `GoogleCalendarService` で書き込む。鍵は管理画面から登録し、暗号化して保存する。

**Tech Stack:** Laravel 10 / google/apiclient（導入済み） / PHPUnit

**Spec:** docs/superpowers/specs/2026-12-30-google-calendar-sync-design.md

## Global Constraints

- 追加の依存なし。PHP 8.1 互換。MySQL と SQLite の両方で動くこと。
- 予定名は「チャンネル名｜配信タイトル」、終了は開始 +1時間、終日は日本時間の日付。
- 手動予定の登録者名は載せない。type が stream の配信だけを載せる。
- 鍵が未設定なら何もしない。Google のエラーで配信取得や画面を止めない。

## 実装上の判断

- 配信中のものも載せる（予定行が配信行に置き換わる Twitch などで、開始と同時に予定が消えるのを防ぐ）。
- 一度載せた配信は、終了後も開始から1日は残す。
- イベント ID は `ccstream<id>` / `ccmanual<id>` に固定し、途中で落ちても二重登録しない。
- グループを削除したら、そのカレンダーも次の同期で削除する。
- 有効なチャンネルがないグループにはカレンダーを作らない。

## Review Focus

- 作成直後に公開設定だけ失敗 → カレンダーを重複作成せず、次回に公開設定をやり直す。
- 1件だけ書き込みに失敗 → 残りの予定は続ける。
- 利用上限エラー → その回は打ち切り、書けた分は次回に送らない。
- 書き込み済みなのに対応表にない（409）/ Google 側で消えていた（404）→ 更新 / 再作成で回復する。
- 日本時間の終日予定が前日にずれない。

### Task 1: API ラッパーと鍵

**Files:** Create `app/Services/GoogleCalendarService.php`, `app/Services/GoogleCalendarException.php`, `app/Support/GoogleCalendarKey.php`; Modify `SettingController`, 設定画面, `routes/web.php`; Test `tests/Feature/Services/GoogleCalendarServiceTest.php`, `tests/Feature/Admin/GoogleCalendarKeyTest.php`

**Produces:** `isConfigured(): bool`, `ping(): void`, `createCalendar(string $summary): string`, `renameCalendar(string $id, string $summary): void`, `makePublic(string $id): void`, `deleteCalendar(string $id): void`, `putEvent(string $calendarId, string $eventId, array $event, bool $exists): void`, `deleteEvent(string $calendarId, string $eventId): void`; `GoogleCalendarException::stopsRun(): bool`

- [ ] 失敗するテスト → 実装 → 成功（insert の 409 は update、delete の 404/410 は成功扱い、予定1件の問題（400・404 など）以外は stopsRun、不正な JSON は保存しない）

### Task 2: 同期コマンド

**Files:** Create migration, `app/Models/GoogleCalendar.php`, `app/Models/GoogleCalendarEvent.php`, `app/Support/CalendarEventBuilder.php`, `app/Console/Commands/SyncGoogleCalendars.php`; Modify `Group.php`, `Kernel.php`; Test `tests/Feature/Commands/SyncGoogleCalendarsTest.php`

- [ ] 失敗するテスト → 実装 → 成功（作成・無変更なら呼び出しなし・変更・削除・子孫グループ・改名・グループ削除・Review Focus の各項目）

### Task 3: 追加ボタンと手順書

**Files:** Modify `resources/views/calendar/index.blade.php`, `README.md`; Test `tests/Feature/GroupPageTest.php`

- [ ] 公開済みカレンダーがあるときだけ追加リンクと通知の説明が出ることをテスト → 実装 → 全テスト成功
