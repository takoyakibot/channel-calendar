<?php

namespace App\Http\Controllers;

use App\Models\ShareImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * X's compose link takes only text and a URL. So the picture made in the share dialog gets a
 * page of its own whose card is that picture, and the compose link carries that page's URL.
 */
class ShareImageController extends Controller
{
    /** What the dialog sends: the picture fitted into X's 1.91:1 card, so nothing is cropped. */
    private const WIDTH = 1600;

    private const HEIGHT = 838;

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'image' => ['required', 'file', 'mimes:jpg', 'max:3072', 'dimensions:width=' . self::WIDTH . ',height=' . self::HEIGHT],
            'title' => 'required|string|max:200',
            'url' => 'required|string|max:2048',
        ]);

        $target = $this->localPath($validated['url']);
        $share = ShareImage::create([
            'key' => Str::random(12),
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'image_path' => $request->file('image')->store('shares', 'uploads'),
            'target' => $target,
        ]);

        return response()->json(['url' => url('/s/' . $share->key)], 201);
    }

    public function show(ShareImage $shareImage)
    {
        return view('share-image', ['share' => $shareImage, 'width' => self::WIDTH, 'height' => self::HEIGHT]);
    }

    /** Only pages of this site: the card must not become a redirect to anywhere else. */
    private function localPath(string $url): string
    {
        $base = url('/');
        $path = substr($url, strlen($base));
        if (! str_starts_with($url, $base) || ! preg_match('~^/(?![/\\\\])[^\s\\\\]*$~', $path)) {
            throw ValidationException::withMessages(['url' => 'このサイトの URL を指定してください。']);
        }

        return $path;
    }
}
