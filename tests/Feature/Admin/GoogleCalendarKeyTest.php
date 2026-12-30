<?php

namespace Tests\Feature\Admin;

use App\Models\Setting;
use App\Models\User;
use App\Services\GoogleCalendarException;
use App\Services\GoogleCalendarService;
use App\Support\GoogleCalendarKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GoogleCalendarKeyTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = '{"type":"service_account","client_id":"123","client_email":"bot@example.iam.gserviceaccount.com","private_key":"SECRET-PEM"}';

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_key_is_saved_encrypted_and_never_shown_again(): void
    {
        $this->put('/admin/settings', ['google_calendar_key' => self::KEY])->assertSessionHas('success');

        $this->assertSame('bot@example.iam.gserviceaccount.com', app(GoogleCalendarKey::class)->email());
        $this->assertStringNotContainsString('SECRET-PEM', DB::table('settings')->value('value'));
        $this->get('/admin/settings')->assertSee('bot@example.iam.gserviceaccount.com')->assertDontSee('SECRET-PEM');
        $this->assertTrue(app(GoogleCalendarService::class)->isConfigured());
    }

    /** @dataProvider badKeys */
    public function test_a_wrong_key_is_rejected_and_the_current_one_kept(string $bad): void
    {
        Setting::set(GoogleCalendarKey::SETTING_KEY, self::KEY);

        $this->put('/admin/settings', ['google_calendar_key' => $bad])->assertSessionHasErrors('google_calendar_key');

        $this->assertSame(self::KEY, Setting::get(GoogleCalendarKey::SETTING_KEY));
    }

    public static function badKeys(): array
    {
        return [[''], ['AIzaSomething'], ['{"installed":{"client_id":"x"}}'], ['{"type":"service_account"}']];
    }

    public function test_other_sections_do_not_touch_the_key(): void
    {
        Setting::set(GoogleCalendarKey::SETTING_KEY, self::KEY);

        $this->put('/admin/settings', ['x_search_keywords' => '配信'])->assertSessionHasNoErrors();

        $this->assertSame(self::KEY, Setting::get(GoogleCalendarKey::SETTING_KEY));
    }

    public function test_connection_test_reports_the_result(): void
    {
        $this->mock(GoogleCalendarService::class, fn ($m) => $m->shouldReceive('ping')->once());
        $this->post('/admin/settings/test-google-calendar')->assertSessionHas('success');

        $this->mock(GoogleCalendarService::class, fn ($m) => $m->shouldReceive('ping')->once()->andThrow(new GoogleCalendarException('API disabled', 403)));
        $this->post('/admin/settings/test-google-calendar')->assertSessionHas('error');
    }
}
