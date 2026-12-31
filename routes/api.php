<?php

use App\Http\Controllers\Api\AnthropicKeyController;
use App\Http\Controllers\Api\CalendarFeedController;
use App\Http\Controllers\Api\ChannelController;
use App\Http\Controllers\Api\ManualScheduleController;
use App\Http\Controllers\Api\PreferenceController;
use App\Http\Controllers\Api\ScheduleImportController;
use App\Http\Controllers\Api\SessionController;
use App\Http\Controllers\Api\ShareDigestController;
use App\Http\Controllers\Api\StreamController;
use App\Http\Controllers\Api\StreamTagController;
use App\Http\Controllers\Api\TagController;
use App\Http\Controllers\Api\TermController;
use App\Http\Controllers\Api\TrendController;
use App\Http\Controllers\Api\TweetPreviewController;
use App\Http\Controllers\Api\VideoPostController;
use App\Http\Controllers\ShareImageController;
use App\Models\Group;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::get('/streams', [StreamController::class, 'index']);
Route::get('/streams/search', [StreamController::class, 'search']);
Route::get('/channels', [ChannelController::class, 'index']);
Route::get('/manual-schedules', [ManualScheduleController::class, 'index']);
Route::get('/video-posts', [VideoPostController::class, 'index']);
Route::get('/tags', [TagController::class, 'index']);
Route::get('/trends', [TrendController::class, 'show']);
// Subscribed to by iPhone / Mac calendars, which poll it on their own schedule.
Route::get('/ical/{path}.ics', [CalendarFeedController::class, 'show'])
    ->where('path', Group::SLUG_PATTERN . '(?:/' . Group::SLUG_PATTERN . ')*');
Route::get('/share-digest', [ShareDigestController::class, 'show'])->middleware('throttle:30,1');

// Additions open to everyone (see issue #51), rate limited per IP. "web" so the
// session (CSRF, and the user when logged in) is available.
Route::middleware('web')->group(function () {
    Route::get('/video-posts/preview', [VideoPostController::class, 'preview'])->middleware('throttle:20,1');
    Route::post('/video-posts', [VideoPostController::class, 'store'])->middleware('throttle:10,1');
    Route::post('/terms/classify', [TermController::class, 'classify'])->middleware('throttle:10,1');
    Route::post('/streams/{stream}/tags', [StreamTagController::class, 'store'])->middleware('throttle:10,1');
    // A fresh CSRF token for a page that has been open longer than the session lifetime.
    Route::get('/session', [SessionController::class, 'show'])->middleware('throttle:30,1');
});

Route::middleware('web', 'auth', 'admin', 'throttle:api')->group(function () {
    Route::delete('/streams/{stream}/tags/{tag}', [StreamTagController::class, 'destroy']);
});

// Signed-in writes keep the 60/min limit that used to cover the whole API.
Route::middleware('web', 'auth', 'throttle:api')->group(function () {
    Route::post('/manual-schedules', [ManualScheduleController::class, 'store']);
    // Reading a pasted announcement runs on the user's own Claude API key.
    Route::post('/manual-schedules/extract', [ScheduleImportController::class, 'extract'])->middleware('throttle:10,1');
    Route::put('/anthropic-key', [AnthropicKeyController::class, 'update'])->middleware('throttle:10,1');
    Route::delete('/anthropic-key', [AnthropicKeyController::class, 'destroy']);
    Route::delete('/manual-schedules/{manualSchedule}', [ManualScheduleController::class, 'destroy']);
    // Files anyone can open afterwards, so uploading them takes an account.
    Route::post('/share-images', [ShareImageController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/preferences', [PreferenceController::class, 'show']);
    Route::put('/preferences', [PreferenceController::class, 'update']);
    Route::get('/tweet-preview', [TweetPreviewController::class, 'show'])->middleware('throttle:30,1');
});
