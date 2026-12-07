<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ScheduleExtractor;
use App\Services\ScheduleExtractorException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The signed-in user's own Claude API key, used to read schedule announcements. */
class AnthropicKeyController extends Controller
{
    public function update(Request $request, ScheduleExtractor $extractor): JsonResponse
    {
        $validated = $request->validate([
            'key' => ['required', 'string', 'max:300', 'starts_with:sk-ant-', 'not_regex:/\s/'],
        ], [
            'key.starts_with' => 'Claude API キー（sk-ant- で始まるもの）を入力してください。',
            'key.not_regex' => 'キーに空白が含まれています。',
        ]);

        try {
            $extractor->verifyKey($validated['key']);
        } catch (ScheduleExtractorException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $user = $request->user();
        $user->anthropic_api_key = $validated['key'];
        $user->save();

        return response()->json(['hint' => self::hint($validated['key'])]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->anthropic_api_key = null;
        $user->save();

        return response()->json(['hint' => null]);
    }

    /** Enough of the key to tell which one is registered, without revealing it. */
    public static function hint(?string $key): ?string
    {
        return $key ? 'sk-ant-…' . substr($key, -4) : null;
    }
}
