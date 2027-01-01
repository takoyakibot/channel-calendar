<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\Group;
use App\Models\Setting;
use App\Models\User;
use App\Support\XSearchKeywords;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GroupPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_group_page_shows_group_name_and_board(): void
    {
        Group::factory()->create(['name' => 'テストグループ', 'slug' => 'aaaa']);

        $response = $this->get('/aaaa');

        $response->assertOk();
        $response->assertSee('テストグループ');
        $response->assertSee('id="board"', false);
        $response->assertSee('"aaaa"', false);
        // Week board navigation: week and single-day steps.
        foreach (['board-prev', 'board-prev-day', 'board-today', 'board-next-day', 'board-next'] as $id) {
            $response->assertSee('id="' . $id . '"', false);
        }
        // Channel filter starts collapsed.
        $response->assertSee('id="channel-filter" class="channel-filter" hidden', false);
        $response->assertSee('class="arrow collapsed"', false);
    }

    public function test_nested_group_page_resolves_by_path(): void
    {
        $parent = Group::factory()->create(['name' => '親', 'slug' => 'aaaa']);
        Group::factory()->create(['name' => '子グループ', 'slug' => 'bbbb', 'parent_id' => $parent->id]);

        $response = $this->get('/aaaa/bbbb');

        $response->assertOk();
        $response->assertSee('子グループ');
        $response->assertSee('"aaaa/bbbb"', false);
    }

    public function test_child_slug_is_not_reachable_at_root(): void
    {
        $parent = Group::factory()->create(['slug' => 'aaaa']);
        Group::factory()->create(['slug' => 'bbbb', 'parent_id' => $parent->id]);

        $this->get('/bbbb')->assertNotFound();
        $this->get('/aaaa/nope')->assertNotFound();
    }

    public function test_parent_page_offers_child_groups_as_toggles(): void
    {
        $parent = Group::factory()->create(['name' => '親', 'slug' => 'aaaa']);
        Group::factory()->create(['name' => '子B', 'slug' => 'bbbb', 'parent_id' => $parent->id]);
        Group::factory()->create(['name' => '子C', 'slug' => 'cccc', 'parent_id' => $parent->id]);
        Group::factory()->create(['name' => '無関係', 'slug' => 'zzzz']);

        $response = $this->get('/aaaa');

        $response->assertOk();
        $response->assertSee('id="subgroup-toggles"', false);
        $response->assertSee('id="subgroup-hint"', false);
        $response->assertSee('そのグループだけに絞り込みます');
        $response->assertSee('子B');
        $response->assertSee('子C');
        $response->assertDontSee('無関係');
    }

    public function test_leaf_group_page_has_no_subgroup_toggles(): void
    {
        $parent = Group::factory()->create(['slug' => 'aaaa']);
        Group::factory()->create(['name' => '子B', 'slug' => 'bbbb', 'parent_id' => $parent->id]);

        $response = $this->get('/aaaa/bbbb');

        $response->assertOk();
        $response->assertDontSee('id="subgroup-toggles"', false);
    }

    public function test_root_page_shows_top_level_groups_as_cards(): void
    {
        $parent = Group::factory()->create(['name' => 'トップA', 'slug' => 'aaaa']);
        Group::factory()->create(['name' => '子B', 'slug' => 'bbbb', 'parent_id' => $parent->id]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('class="group-card"', false);
        $response->assertSee('トップA');
        $response->assertDontSee('子B');
    }

    public function test_logged_in_group_page_offers_x_search_link_in_the_schedule_modal(): void
    {
        config(['services.x.search_keywords' => ['予定', '配信']]);
        // The stored global setting wins over the .env default.
        Setting::set(XSearchKeywords::SETTING_KEY, '告知,スケジュール');
        Group::factory()->create(['name' => 'G', 'slug' => 'aaaa']);

        $response = $this->actingAs(User::factory()->create())->get('/aaaa');

        $response->assertOk();
        $response->assertSee('id="modal-x-search"', false);
        $response->assertSee('id="x-group-search"', false);
        $response->assertSee('xGroupSearchUrls', false);
        $response->assertSee('X_SEARCH_KEYWORDS', false);
        // @json escapes non-ASCII, so compare against the encoded form.
        $response->assertSee(json_encode('告知'), false);
        $response->assertDontSee(json_encode('予定'), false);
    }

    public function test_x_share_button_fetches_the_digest_on_click_with_the_page_link_as_fallback(): void
    {
        Group::factory()->create(['name' => 'テストG', 'slug' => 'aaaa']);

        $response = $this->get('/aaaa');

        $response->assertOk();
        $response->assertSee('id="share-x-btn"', false);
        $response->assertSee('https://x.com/intent/tweet?url=' . urlencode(url('/aaaa')), false);
        $response->assertSee("fetchList('/api/share-digest'", false);
    }

    public function test_share_channel_names_checkbox_defaults_off_for_a_one_channel_group(): void
    {
        $solo = Group::factory()->create(['slug' => 'solo']);
        $solo->channels()->attach(Channel::factory()->create());
        $duo = Group::factory()->create(['slug' => 'duo']);
        $duo->channels()->attach(Channel::factory()->count(2)->create());

        $this->get('/solo')->assertOk()
            ->assertSee('id="share-x-channels"', false)
            ->assertDontSee('id="share-x-channels" checked', false);
        $this->get('/duo')->assertOk()
            ->assertSee('id="share-x-channels" checked', false);
    }

    public function test_unknown_group_slug_returns_404(): void
    {
        $this->get('/nope')->assertNotFound();
    }

    public function test_group_route_does_not_shadow_auth_routes(): void
    {
        // /auth/google is a reserved first segment; it must reach Socialite (a redirect), not the group catch-all (404).
        $this->get('/auth/google')->assertStatus(302);
        $this->get('/admin/channels')->assertRedirect(route('auth.google'));
    }

    public function test_group_thumbnail_is_used_as_share_card_image(): void
    {
        Group::factory()->create(['slug' => 'pic', 'thumbnail_url' => 'https://example.com/pic.png']);
        Group::factory()->create(['slug' => 'plain', 'thumbnail_url' => null]);

        $this->get('/pic')
            ->assertSee('<meta property="og:image" content="https://example.com/pic.png">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
        $this->get('/plain')
            ->assertDontSee('og:image', false)
            ->assertSee('<meta name="twitter:card" content="summary">', false);
    }

    public function test_calendar_menu_offers_iphone_always_and_google_once_public(): void
    {
        $parent = Group::factory()->create(['slug' => 'aaaa']);
        $group = Group::factory()->create(['slug' => 'bbbb', 'parent_id' => $parent->id]);
        $google = 'https://calendar.google.com/calendar/u/0?cid=' . rtrim(base64_encode('abc@group.calendar.google.com'), '=');

        $calendar = \App\Models\GoogleCalendar::create(['group_id' => $group->id, 'calendar_id' => 'abc@group.calendar.google.com', 'summary' => 'x']);
        $this->get('/aaaa/bbbb')
            ->assertSee('href="webcal://localhost/api/ical/aaaa/bbbb.ics"', false)
            ->assertSee('「通知を削除」をオフ')
            ->assertDontSee('calendar.google.com', false);

        $calendar->update(['published_at' => now()]);
        $this->get('/aaaa/bbbb')->assertSee($google, false);
    }

    public function test_page_has_a_hidden_notice_for_when_every_channel_is_filtered_out(): void
    {
        Group::factory()->create(['slug' => 'aaaa']);

        $this->get('/aaaa')->assertSee('id="all-hidden-note" class="shared-note" role="status" hidden', false);
    }
}
