<?php

namespace Tests\Feature\Api;

use App\Models\Channel;
use App\Models\Stream;
use App\Models\Tag;
use App\Models\User;
use App\Support\StreamTagger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TermClassifyTest extends TestCase
{
    use RefreshDatabase;

    private function seedStreams(): void
    {
        Channel::factory()->create();
        Stream::factory()->create(['title' => '【Woodo】はじめて']);
        Stream::factory()->create(['title' => '【Woodo/初見歓迎】2回目']);
        Stream::factory()->create(['title' => '【マイクラ】建築']);
        (new StreamTagger())->retagAll();
    }

    public function test_guest_can_classify_a_term_as_a_new_game_and_every_stream_gets_the_tag(): void
    {
        $this->seedStreams();
        $this->assertDatabaseHas('unmatched_terms', ['term' => 'woodo']);

        $response = $this->postJson('/api/terms/classify', ['term' => 'Woodo', 'kind' => 'game']);

        $response->assertCreated()->assertJsonPath('tag.name', 'Woodo')->assertJsonPath('tag.kind', 'game');
        $this->assertDatabaseHas('tag_aliases', ['alias' => 'woodo']);
        $this->assertSame(2, Tag::where('name', 'Woodo')->first()->streams()->count());
        $this->assertDatabaseMissing('unmatched_terms', ['term' => 'woodo']);
        $this->assertDatabaseHas('unmatched_terms', ['term' => '初見歓迎']);
        $this->assertDatabaseHas('activity_logs', ['user_id' => null, 'action' => 'classify_term']);
    }

    public function test_a_term_can_be_attached_to_an_existing_tag_as_an_alias(): void
    {
        $this->seedStreams();
        $mc = Tag::createWithAlias('Minecraft', 'game');

        $this->postJson('/api/terms/classify', ['term' => 'マイクラ', 'kind' => 'game', 'tag_id' => $mc->id])
            ->assertCreated()->assertJsonPath('tag.id', $mc->id);

        $this->assertDatabaseHas('tag_aliases', ['tag_id' => $mc->id, 'alias' => 'マイクラ']);
        $this->assertSame(['Minecraft'], Stream::where('title', '【マイクラ】建築')->first()->tags->pluck('name')->all());
        $this->assertSame(1, Tag::count());
    }

    public function test_a_term_trimmed_by_hand_tags_the_longer_titles_and_clears_the_longer_term(): void
    {
        Channel::factory()->create();
        Stream::factory()->create(['title' => '【マイクラ建築】お城']);
        Stream::factory()->create(['title' => '【マイクラ】サバイバル']);
        (new StreamTagger())->retagAll();
        $this->assertDatabaseHas('unmatched_terms', ['term' => 'マイクラ建築']);

        // Picked up as 「マイクラ建築」, sent as 「マイクラ」.
        $this->postJson('/api/terms/classify', ['term' => 'マイクラ', 'kind' => 'game', 'name' => 'マイクラ'])
            ->assertCreated()->assertJsonPath('tag.name', 'マイクラ');

        $this->assertDatabaseHas('tag_aliases', ['alias' => 'マイクラ']);
        $this->assertDatabaseMissing('tag_aliases', ['alias' => 'マイクラ建築']);
        $this->assertSame(2, Tag::where('name', 'マイクラ')->first()->streams()->count());
        $this->assertDatabaseMissing('unmatched_terms', ['term' => 'マイクラ建築']);
    }

    public function test_a_term_can_be_ignored_and_a_classified_term_cannot_be_reclassified(): void
    {
        $this->seedStreams();

        $this->postJson('/api/terms/classify', ['term' => '初見歓迎', 'kind' => 'ignore'])->assertCreated()->assertJsonPath('tag', null);
        $this->assertDatabaseHas('ignored_terms', ['term' => '初見歓迎']);
        $this->assertDatabaseMissing('unmatched_terms', ['term' => '初見歓迎']);

        $this->postJson('/api/terms/classify', ['term' => '初見歓迎', 'kind' => 'category'])->assertStatus(409)
            ->assertJsonPath('message', '「初見歓迎」は無視する語句に登録されています。変更は管理者に依頼してください。');
        $this->postJson('/api/terms/classify', ['term' => 'Woodo', 'kind' => 'game'])->assertCreated();
        $this->postJson('/api/terms/classify', ['term' => 'WOODO', 'kind' => 'category'])->assertStatus(409)
            ->assertJsonPath('message', '「WOODO」は既にゲーム「Woodo」の別名です。変更は管理者に依頼してください。');
    }

    public function test_spacing_variants_of_a_japanese_term_are_one_term(): void
    {
        Channel::factory()->create();
        Stream::factory()->create(['title' => '【卯乃花 露芭】1']);
        Stream::factory()->create(['title' => '【卯乃花露芭】2']);
        (new StreamTagger())->retagAll();
        $this->assertDatabaseHas('unmatched_terms', ['term' => '卯乃花露芭', 'count' => 2]);

        $this->postJson('/api/terms/classify', ['term' => '卯乃花 露芭', 'kind' => 'ignore'])->assertCreated();

        $this->assertDatabaseHas('ignored_terms', ['term' => '卯乃花露芭']);
        $this->assertDatabaseMissing('unmatched_terms', ['term' => '卯乃花露芭']);
        $this->postJson('/api/terms/classify', ['term' => '卯乃花露芭', 'kind' => 'category'])->assertStatus(409);
    }

    public function test_validation_and_bans(): void
    {
        $this->seedStreams();

        $this->postJson('/api/terms/classify', ['term' => 'Woodo', 'kind' => 'other'])->assertStatus(422)->assertJsonValidationErrors('kind');
        $this->postJson('/api/terms/classify', ['term' => 'x', 'kind' => 'game'])->assertStatus(422)->assertJsonValidationErrors('term');
        $this->actingAs(User::factory()->create(['is_banned' => true]))
            ->postJson('/api/terms/classify', ['term' => 'Woodo', 'kind' => 'game'])->assertForbidden();
    }
}
