<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SessionController extends Controller
{
    /**
     * The current CSRF token and whether the visitor is signed in.
     *
     * A page left open past the session lifetime still holds the token it was
     * rendered with, so its next POST would be refused with a 419. The page
     * calls this to pick up a live token (the remember cookie signs the user
     * back in on the way) instead of making them reload and retype.
     */
    public function show(Request $request): JsonResponse
    {
        return response()
            ->json([
                'csrf_token' => $request->session()->token(),
                'authenticated' => $request->user() !== null,
            ])
            ->header('Cache-Control', 'no-store');
    }
}
