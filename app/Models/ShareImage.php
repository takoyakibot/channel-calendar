<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** A share image with its own URL (/s/{key}), so a post with that URL shows the picture as its card. */
class ShareImage extends Model
{
    protected $fillable = ['key', 'user_id', 'title', 'image_path', 'target'];

    public function getRouteKeyName(): string
    {
        return 'key';
    }

    public function imageUrl(): string
    {
        return url(Storage::disk('uploads')->url($this->image_path));
    }
}
