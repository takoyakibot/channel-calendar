<?php

namespace Tests\Unit;

use App\Models\Channel;
use App\Services\ScheduleExtractor;
use Tests\TestCase;

class ScheduleExtractorNormalizeTest extends TestCase
{
    public function test_rows_are_cleaned_and_unknown_channels_are_left_for_the_person_to_pick(): void
    {
        $channel = new Channel();
        $channel->id = 7;

        $rows = (new ScheduleExtractor())->normalize([
            ['channel_id' => 7, 'channel_text' => 'みこ', 'date' => '2030-12-24', 'time' => '9:05', 'title' => ' 歌枠 ', 'platform' => 'youtube_twitch'],
            ['channel_id' => 99, 'channel_text' => '誰か', 'date' => '2030-12-25', 'time' => '', 'title' => '雑談', 'platform' => 'tiktok'],
            ['channel_id' => 7, 'channel_text' => '', 'date' => '2030-02-30', 'time' => '20:00', 'title' => 'ない日', 'platform' => 'youtube_twitch'],
            ['channel_id' => 7, 'channel_text' => '', 'date' => '2030-12-26', 'time' => '25:00', 'title' => '深夜', 'platform' => 'youtube_twitch'],
            'not a row',
        ], collect([$channel]));

        $this->assertSame([
            ['channel_id' => 7, 'channel_text' => 'みこ', 'date' => '2030-12-24', 'time' => '09:05', 'title' => '歌枠', 'platform' => null],
            ['channel_id' => null, 'channel_text' => '誰か', 'date' => '2030-12-25', 'time' => null, 'title' => '雑談', 'platform' => 'tiktok'],
            ['channel_id' => 7, 'channel_text' => '', 'date' => '2030-12-26', 'time' => null, 'title' => '深夜', 'platform' => null],
        ], $rows);
    }
}
