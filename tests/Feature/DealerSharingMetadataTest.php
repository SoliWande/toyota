<?php

namespace Tests\Feature;

use App\Models\Dealer;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Request;
use Tests\Support\TestDatabase;
use Tests\TestCase;

class DealerSharingMetadataTest extends TestCase
{
    use DatabaseTransactions {
        beginDatabaseTransaction as private beginTestTransaction;
    }

    private const FACEBOOK_AGENT = 'facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)';

    public function beginDatabaseTransaction(): void
    {
        TestDatabase::assertIsolated();
        $this->beginTestTransaction();
    }

    protected function tearDown(): void
    {
        Request::setTrustedHosts([]);
        parent::tearDown();
    }

    private function metadata(string $html, string $canonical): array
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html);
        $xpath = new DOMXPath($document);
        $links = $xpath->query('/html/head/link[@rel="canonical"]');
        $this->assertCount(1, $links);
        $this->assertSame($canonical, $links->item(0)->getAttribute('href'));
        $metadata = [];

        foreach ($xpath->query('/html/head/meta[starts-with(@property, "og:")]') as $tag) {
            $key = $tag->getAttribute('property');
            $this->assertArrayNotHasKey($key, $metadata);
            $metadata[$key] = $tag->getAttribute('content');
        }

        return $metadata;
    }

    public function test_dealer_profiles_keep_distinct_and_escaped_metadata_for_both_public_routes(): void
    {
        $host = parse_url(config('app.url'), PHP_URL_HOST);
        config(['dealer.public_base_url' => 'http://'.$host]);
        $disk = Storage::fake('dealer_photos');
        $dealers = [
            [Dealer::factory()->create(['name' => 'Toyota "A" & <B>', 'province' => null, 'photo_path' => 'one.jpg']), 'one.jpg', 1200, 630],
            [Dealer::factory()->create(['name' => 'Toyota Bình Định', 'province' => 'Bình Định', 'photo_path' => 'two.jpg']), 'two.jpg', 960, 540],
        ];
        foreach ($dealers as [, $name, $width, $height]) {
            $disk->putFileAs('', UploadedFile::fake()->image($name, $width, $height), $name);
        }
        $this->app->detectEnvironment(fn () => 'production');
        $this->withHeader('User-Agent', self::FACEBOOK_AGENT);
        foreach ([$dealers[0], $dealers[1], $dealers[0]] as [$dealer, $name, $width, $height]) {
            $canonical = 'https://'.$host.'/'.$dealer->slug.'/';
            $image = 'https://'.$host.'/dealers/'.$dealer->id.'/share-image?v='.hash('sha256', $name);
            $location = $dealer->province ? ' ('.$dealer->province.')' : '';
            foreach ([$canonical.'?test=ignored', route('dealers.competition', $dealer, absolute: false)] as $url) {
                $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'text/html; charset=utf-8');
                $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
                $response->assertDontSee('<B> – Cộng đồng', false);
                $this->assertSame([
                    'og:title' => $dealer->name.' – Cộng đồng Toyota Veloz & Hilux',
                    'og:description' => 'Tham gia cộng đồng Toyota, đăng ký thông tin và kết nối cùng đại lý '.$dealer->name.$location.'.',
                    'og:type' => 'website',
                    'og:site_name' => 'Cộng đồng Toyota Veloz & Hilux',
                    'og:locale' => 'vi_VN',
                    'og:url' => $canonical,
                    'og:image' => $image,
                    'og:image:secure_url' => $image,
                    'og:image:width' => (string) $width,
                    'og:image:height' => (string) $height,
                ], $this->metadata($response->getContent(), $canonical));
            }
            $photo = $this->get($image)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
            $this->assertSame($disk->path($name), $photo->baseResponse->getFile()->getPathname());
            $this->assertSame([$width, $height], array_slice(getimagesize($photo->baseResponse->getFile()->getPathname()), 0, 2));
            $this->get(route('dealers.show', $dealer))->assertStatus(301)->assertRedirect($canonical);
        }
        $this->assertGuest();
    }

    public function test_missing_or_invalid_dealer_image_uses_program_art_even_with_a_manager_avatar(): void
    {
        config(['dealer.public_base_url' => 'https://community.example.test/toyota']);
        $disk = Storage::fake('dealer_photos');
        $disk->put('broken.jpg', 'not a photo');
        Storage::fake('dealer_avatars')->putFileAs('', UploadedFile::fake()->image('manager.jpg'), 'manager.jpg');
        $dealer = Dealer::factory()->create();
        $manager = User::factory()->dealer()->create(['dealer_id' => $dealer->id, 'avatar_path' => 'manager.jpg']);
        config(['dealer-registration.manager_contacts' => [$dealer->slug => $manager->id]]);
        $canonical = 'https://community.example.test/toyota/'.$dealer->slug.'/';

        foreach ([null, 'missing.jpg', 'broken.jpg'] as $path) {
            $dealer->forceFill(['photo_path' => $path])->save();
            $html = $this->get(route('dealers.profile', $dealer->slug))->assertOk()->getContent();
            $metadata = $this->metadata($html, $canonical);
            $this->assertSame('https://community.example.test/toyota/competition/hero-desktop.png', $metadata['og:image']);
            $this->assertSame($metadata['og:image'], $metadata['og:image:secure_url']);
            [$width, $height] = getimagesize(public_path('competition/hero-desktop.png'));
            $this->assertSame((string) $width, $metadata['og:image:width']);
            $this->assertSame((string) $height, $metadata['og:image:height']);
            $this->get(route('dealers.share-image', $dealer))->assertNotFound();
        }
    }

    public function test_public_directory_and_other_pages_do_not_receive_dealer_metadata(): void
    {
        foreach (['dealers.index', 'leaderboard', 'campaign.rules'] as $route) {
            $this->get(route($route))->assertOk()->assertDontSee('property="og:', false);
        }
    }
}
