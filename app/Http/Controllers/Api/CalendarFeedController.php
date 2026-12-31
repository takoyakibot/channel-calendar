<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Support\CalendarEventBuilder;
use App\Support\IcalFeed;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CalendarFeedController extends Controller
{
    /** A group's upcoming streams for calendar apps to subscribe to; same contents as its Google calendar. */
    public function show(Request $request, string $path, CalendarEventBuilder $builder, IcalFeed $feed): Response
    {
        $group = Group::resolvePath($path);
        abort_unless($group, 404);

        // Finished streams stay for a day if they had been announced, which the Google sync keeps track of.
        $written = $group->googleCalendar?->events()->pluck('event_id')->all() ?? [];

        return response($feed->render("{$group->name} 配信予定", $builder->forGroup($group, $written), $request->getHost()))
            ->header('Content-Type', 'text/calendar; charset=utf-8')
            ->header('Cache-Control', 'no-cache');
    }
}
