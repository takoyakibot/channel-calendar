<?php

namespace Tests\Feature\Api;

use App\Models\Channel;
use App\Models\User;
use App\Services\ScheduleExtractor;
use App\Services\ScheduleExtractorException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Mockery;
use Tests\TestCase;

class ScheduleImportTest extends TestCase
{
    use RefreshDatabase;

    private function userWithKey(): User
    {
        $user = User::factory()->create();
        $user->anthropic_api_key = 'sk-ant-api03-test-abcd';
        $user->save();

        return $user;
    }

    public function test_guest_cannot_extract(): void
    {
        $this->postJson('/api/manual-schedules/extract', ['text' => 'x'])->assertUnauthorized();
    }

    public function test_extract_needs_a_registered_key(): void
    {
        $this->mock(ScheduleExtractor::class)->shouldNotReceive('extract');

        $this->actingAs(User::factory()->create())
            ->postJson('/api/manual-schedules/extract', ['text' => '12/24 20:00 歌枠'])
            ->assertUnprocessable()
            ->assertJsonPath('message', '先に Claude API キーを登録してください。');
    }

    public function test_extract_passes_the_users_key_and_active_channels_and_returns_candidates(): void
    {
        $channel = Channel::factory()->create(['name' => '星宮みこ']);
        Channel::factory()->create(['is_active' => false]);
        $candidate = ['channel_id' => $channel->id, 'channel_text' => 'みこ', 'date' => '2030-12-24', 'time' => '20:00', 'title' => '歌枠', 'platform' => null];

        $this->mock(ScheduleExtractor::class)
            ->shouldReceive('extract')
            ->once()
            ->with('sk-ant-api03-test-abcd', '12/24 20:00 歌枠', Mockery::on(fn (Collection $c) => $c->pluck('id')->map(fn ($id) => (int) $id)->all() === [$channel->id]), Mockery::any())
            ->andReturn([$candidate]);

        $this->actingAs($this->userWithKey())
            ->postJson('/api/manual-schedules/extract', ['text' => '12/24 20:00 歌枠'])
            ->assertOk()
            ->assertExactJson(['schedules' => [$candidate]]);
    }

    public function test_extractor_failure_is_shown_as_a_message(): void
    {
        $this->mock(ScheduleExtractor::class)
            ->shouldReceive('extract')
            ->andThrow(new ScheduleExtractorException('API キーが無効です。設定から登録し直してください。'));

        $this->actingAs($this->userWithKey())
            ->postJson('/api/manual-schedules/extract', ['text' => '明日 21時 雑談'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'API キーが無効です。設定から登録し直してください。');
    }

    public function test_text_is_limited(): void
    {
        $this->actingAs($this->userWithKey())
            ->postJson('/api/manual-schedules/extract', ['text' => str_repeat('あ', 5001)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('text');
    }

    public function test_key_is_verified_then_stored_encrypted_and_never_serialized(): void
    {
        $this->mock(ScheduleExtractor::class)->shouldReceive('verifyKey')->once()->with('sk-ant-api03-new-wxyz');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->putJson('/api/anthropic-key', ['key' => 'sk-ant-api03-new-wxyz'])
            ->assertOk()
            ->assertExactJson(['hint' => 'sk-ant-…wxyz']);

        $user->refresh();
        $this->assertSame('sk-ant-api03-new-wxyz', $user->anthropic_api_key);
        $this->assertDatabaseMissing('users', ['anthropic_api_key' => 'sk-ant-api03-new-wxyz']);
        $this->assertArrayNotHasKey('anthropic_api_key', $user->toArray());
    }

    public function test_rejected_key_is_not_stored(): void
    {
        $this->mock(ScheduleExtractor::class)->shouldReceive('verifyKey')
            ->andThrow(new ScheduleExtractorException('API キーが無効です。設定から登録し直してください。'));
        $user = User::factory()->create();

        $this->actingAs($user)
            ->putJson('/api/anthropic-key', ['key' => 'sk-ant-api03-bad'])
            ->assertUnprocessable();

        $this->assertNull($user->refresh()->anthropic_api_key);
    }

    public function test_something_that_is_not_a_claude_key_is_refused_without_calling_the_api(): void
    {
        $this->mock(ScheduleExtractor::class)->shouldNotReceive('verifyKey');

        $this->actingAs(User::factory()->create())
            ->putJson('/api/anthropic-key', ['key' => 'sk-proj-openai'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('key');
    }

    public function test_key_can_be_removed(): void
    {
        $user = $this->userWithKey();

        $this->actingAs($user)->deleteJson('/api/anthropic-key')->assertOk();

        $this->assertNull($user->refresh()->anthropic_api_key);
    }
}
