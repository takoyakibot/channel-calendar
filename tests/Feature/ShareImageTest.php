<?php

namespace Tests\Feature;

use App\Models\ShareImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ShareImageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('uploads');
    }

    private function payload(array $override = []): array
    {
        return $override + [
            'image' => UploadedFile::fake()->image('share.jpg', 1600, 838),
            'title' => '2026年の配信ジャンルランキング',
            'url' => url('/amawauru?view=month&date=2026-12-30'),
        ];
    }

    public function test_the_picture_gets_a_page_whose_card_is_the_picture(): void
    {
        $url = $this->actingAs(User::factory()->create())
            ->post('/api/share-images', $this->payload(), ['Accept' => 'application/json'])
            ->assertCreated()->json('url');

        $share = ShareImage::sole();
        Storage::disk('uploads')->assertExists($share->image_path);
        $this->assertSame(url('/s/' . $share->key), $url);
        $this->get($url)->assertOk()
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
            ->assertSee('<meta property="og:image" content="' . $share->imageUrl() . '">', false)
            ->assertSee('<title>2026年の配信ジャンルランキング</title>', false)
            ->assertSee(e(url('/amawauru?view=month&date=2026-12-30')), false);
    }

    public function test_guests_cannot_upload(): void
    {
        $this->post('/api/share-images', $this->payload(), ['Accept' => 'application/json'])->assertUnauthorized();
        $this->assertSame(0, ShareImage::count());
    }

    /** @dataProvider badUrls */
    public function test_the_page_only_leads_to_this_site(string $url): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/api/share-images', $this->payload(['url' => $url]), ['Accept' => 'application/json'])
            ->assertJsonValidationErrors('url');
        $this->assertSame([], Storage::disk('uploads')->allFiles());
    }

    public static function badUrls(): array
    {
        return [['https://evil.example/'], ['http://localhost.evil.example/x'], ['http://localhost//evil.example'], ['javascript:alert(1)']];
    }

    public function test_only_a_card_sized_jpeg_is_accepted(): void
    {
        $this->actingAs(User::factory()->create());
        foreach ([UploadedFile::fake()->image('a.jpg', 800, 600), UploadedFile::fake()->create('a.svg', 5, 'image/svg+xml')] as $file) {
            $this->post('/api/share-images', $this->payload(['image' => $file]), ['Accept' => 'application/json'])
                ->assertJsonValidationErrors('image');
        }
    }

    public function test_an_unknown_key_is_not_found(): void
    {
        $this->get('/s/doesnotexist')->assertNotFound();
    }
}
