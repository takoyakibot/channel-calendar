<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Channel;
use App\Models\Group;
use App\Services\ScheduleExtractor;
use App\Services\ScheduleExtractorException;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Reads a pasted schedule announcement into manual-entry candidates. Nothing is
 * saved: the page shows the candidates, and the person registers the ones they
 * confirm through the usual manual-schedule endpoint.
 */
class ScheduleImportController extends Controller
{
    public function extract(Request $request, ScheduleExtractor $extractor): JsonResponse
    {
        $user = $request->user();
        if ($user->is_banned) {
            return response()->json(['message' => 'アカウントが停止されています。'], 403);
        }
        $apiKey = $user->anthropicApiKey();
        if (! $apiKey) {
            return response()->json(['message' => '先に Claude API キーを登録してください。'], 422);
        }

        $validated = $request->validate([
            'text' => 'required|string|max:5000',
            'group' => 'nullable|string|max:255',
        ]);

        $channels = Channel::active()
            ->with('aliases')
            ->when($validated['group'] ?? null, function ($q, string $path) {
                $group = Group::resolvePath($path);
                abort_unless($group, 404);
                $q->whereHas('groups', fn ($g) => $g->whereIn('groups.id', $group->subtreeIds()));
            })
            ->orderBy('name')
            ->get();

        try {
            $schedules = $extractor->extract($apiKey, $validated['text'], $channels, CarbonImmutable::now());
        } catch (ScheduleExtractorException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['schedules' => $schedules]);
    }
}
