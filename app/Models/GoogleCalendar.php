<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** The public Google calendar that mirrors one group's upcoming streams. */
class GoogleCalendar extends Model
{
    protected $fillable = ['group_id', 'calendar_id', 'summary', 'published_at'];

    protected $casts = ['published_at' => 'datetime'];

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(GoogleCalendarEvent::class);
    }

    /** Opens Google Calendar and offers to add this calendar to the viewer's own list. */
    public function subscribeUrl(): string
    {
        return 'https://calendar.google.com/calendar/u/0?cid=' . rtrim(base64_encode($this->calendar_id), '=');
    }
}
