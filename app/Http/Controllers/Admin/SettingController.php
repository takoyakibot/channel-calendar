<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\GoogleCalendarService;
use App\Services\YouTubeService;
use App\Support\GoogleCalendarKey;
use App\Support\XSearchKeywords;
use App\Support\YouTubeApiKey;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    // The official "YouTube" channel — a stable id to probe the API key with.
    private const PROBE_CHANNEL_ID = 'UCBR8-60-B28hp2BmDPdntcQ';

    public function edit(YouTubeApiKey $apiKey, GoogleCalendarKey $calendarKey)
    {
        return view('admin.settings.edit', [
            'maskedKey' => $apiKey->masked(),
            'calendarKeyEmail' => $calendarKey->email(),
            'keySource' => $apiKey->source(),
            'xSearchKeywords' => implode(', ', XSearchKeywords::parse(Setting::get(XSearchKeywords::SETTING_KEY))),
            'xSearchDefault' => implode(', ', (array) config('services.x.search_keywords', [])),
            'xSearchEffective' => implode(', ', XSearchKeywords::global()),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'youtube_api_key' => 'nullable|string|max:255',
            'x_search_keywords' => 'nullable|string|max:255',
            'google_calendar_key' => ['sometimes', 'required', 'string', 'max:10000', function (string $attribute, mixed $value, \Closure $fail) {
                if (is_string($value) && GoogleCalendarKey::parse($value) === null) {
                    $fail('サービスアカウントの鍵（JSON ファイルの中身）を貼り付けてください。');
                }
            }],
        ], [
            'google_calendar_key.required' => 'サービスアカウントの鍵（JSON ファイルの中身）を貼り付けてください。',
        ]);

        // Each settings section posts its own form, so only touch the fields that were sent.
        if ($request->has('youtube_api_key')) {
            Setting::set(YouTubeApiKey::SETTING_KEY, trim((string) ($data['youtube_api_key'] ?? '')));
        }

        if ($request->has('x_search_keywords')) {
            Setting::set(XSearchKeywords::SETTING_KEY, XSearchKeywords::normalize($data['x_search_keywords'] ?? null));
        }

        if ($request->has('google_calendar_key')) {
            Setting::set(GoogleCalendarKey::SETTING_KEY, $data['google_calendar_key']);
        }

        return redirect('/admin/settings')->with('success', '設定を保存しました。');
    }

    public function testGoogleCalendar(GoogleCalendarService $google)
    {
        try {
            $google->ping();

            return redirect('/admin/settings')->with('success', 'Google カレンダーの接続テスト成功。5分以内に同期が始まります。');
        } catch (\Throwable $e) {
            return redirect('/admin/settings')->with('error', 'Google カレンダーの接続テスト失敗: ' . $e->getMessage());
        }
    }

    public function test(YouTubeService $youtube)
    {
        try {
            $info = $youtube->getChannelInfo(self::PROBE_CHANNEL_ID);

            return redirect('/admin/settings')
                ->with('success', "接続テスト成功: チャンネル「{$info['name']}」を取得できました。");
        } catch (\Throwable $e) {
            return redirect('/admin/settings')
                ->with('error', '接続テスト失敗: ' . $e->getMessage());
        }
    }
}
