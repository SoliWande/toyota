<?php

namespace Tests\Feature;

use App\Models\Dealer;
use App\Models\User;
use App\Services\DealerProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\TestDatabase;
use Tests\TestCase;

class DealerStandeeTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        TestDatabase::assertIsolated();
    }

    public function test_admin_downloads_real_canonical_png_and_pdf_including_inactive_dealers(): void
    {
        $admin = User::factory()->admin()->create();
        $dealer = Dealer::factory()->inactive()->create();
        $profile = app(DealerProfile::class);
        $png = $this->actingAs($admin)->get(route('admin.dealers.download', [$dealer, 'png']), ['Host' => 'attacker.invalid'])
            ->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('Cache-Control', 'no-store, private');
        $this->assertSame($profile->qr($dealer), $png->getContent());
        $pdf = $this->get(route('admin.dealers.download', [$dealer, 'pdf']), ['Host' => 'attacker.invalid'])
            ->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'attachment; filename="dealer-'.$dealer->id.'-standee-a4.pdf"');
        $this->assertStringStartsWith('%PDF-1.4', $pdf->getContent());
        $this->assertStringContainsString(bin2hex($profile->url($dealer)), $pdf->getContent());
        $this->assertStringNotContainsString('attacker.invalid', $pdf->getContent());
    }

    public function test_admin_download_routes_require_active_admin_and_reject_unknown_formats(): void
    {
        $dealer = Dealer::factory()->create();
        $url = route('admin.dealers.download', [$dealer, 'pdf']);
        $this->getJson($url)->assertUnauthorized();
        foreach ([User::factory()->active()->create(), User::factory()->dealer()->active()->create(), User::factory()->admin()->create(['status' => 'blocked'])] as $user) {
            $this->actingAs($user)->getJson($url)->assertForbidden();
        }
        $this->actingAs(User::factory()->admin()->create())->get('/admin/dealers/'.$dealer->id.'/download/svg')->assertNotFound();
    }

    public function test_download_is_a4_pdf_with_canonical_qr_and_logo_and_never_uses_request_host_or_dealer_id(): void
    {
        $manager = User::factory()->dealer()->create();
        $manager->dealer->update(['name' => 'Toyota Đại lý thử nghiệm tiếng Việt']);
        $foreign = User::factory()->dealer()->create();
        $profile = app(DealerProfile::class);
        $response = $this->actingAs($manager)->get(route('dealer.standee', ['dealer_id' => $foreign->dealer_id]), ['Host' => 'attacker.invalid'])
            ->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('Content-Disposition', 'attachment; filename="dealer-'.$manager->dealer_id.'-standee-a4.pdf"');
        $pdf = $response->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringContainsString('/MediaBox [0 0 595.276 841.890]', $pdf);
        $this->assertStringContainsString(bin2hex($profile->url($manager->dealer)), $pdf);
        $this->assertStringNotContainsString(bin2hex($profile->url($foreign->dealer)), $pdf);
        $this->assertStringNotContainsString('attacker.invalid', $pdf);
        preg_match('/\/Filter \/FlateDecode \/Length (\d+)>>\nstream\n/', $pdf, $match, PREG_OFFSET_CAPTURE);
        $offset = $match[0][1] + strlen($match[0][0]);
        $pixels = gzuncompress(substr($pdf, $offset, (int) $match[1][0]));
        $this->assertSame(2480 * 3508 * 3, strlen($pixels));
        $qr = imagecreatefromstring($profile->qr($manager->dealer));
        // Compare the entire embedded QR at source-pixel centres, including its quiet zone.
        $mismatches = 0;
        for ($y = 0; $y < 600; $y++) {
            for ($x = 0; $x < 600; $x++) {
                $dx = 440 + (int) floor(($x + .5) * 1600 / 600);
                $dy = 1430 + (int) floor(($y + .5) * 1600 / 600);
                $pixelOffset = ($dy * 2480 + $dx) * 3;
                $expected = imagecolorat($qr, $x, $y);
                $rgb = chr(($expected >> 16) & 255).chr(($expected >> 8) & 255).chr($expected & 255);
                $mismatches += substr($pixels, $pixelOffset, 3) !== $rgb ? 1 : 0;
            }
        }
        $this->assertSame(0, $mismatches, 'PDF must contain the existing canonical QR without changes.');
        $logoRegion = substr($pixels, 350 * 2480 * 3, 2480 * 50 * 3);
        $this->assertNotSame(str_repeat("\xff", strlen($logoRegion)), $logoRegion);
        preg_match('/startxref\n(\d+)\n%%EOF/', $pdf, $xref);
        $this->assertSame('xref', substr($pdf, (int) $xref[1], 4));
        preg_match_all('/(\d{10}) 00000 n /', $pdf, $entries);
        $this->assertCount(6, $entries[1]);
        foreach ($entries[1] as $index => $entry) {
            $this->assertStringStartsWith(($index + 1).' 0 obj', substr($pdf, (int) $entry, 20));
        }
    }

    public function test_standee_keeps_role_and_account_status_permissions(): void
    {
        $this->getJson(route('dealer.standee'))->assertUnauthorized();
        foreach ([User::factory()->active()->create(), User::factory()->admin()->create(),
            User::factory()->dealer()->create(['status' => 'pending']),
            User::factory()->dealer()->create(['status' => 'blocked']),
            User::factory()->dealer()->create(['status' => 'rejected'])] as $user) {
            $this->actingAs($user)->getJson(route('dealer.standee'))->assertForbidden();
        }
    }

    public function test_unavailable_sizes_display_pending_status_and_reject_direct_downloads(): void
    {
        $manager = User::factory()->dealer()->create();
        $admin = User::factory()->admin()->create();
        $dealer = $manager->dealer;
        $html = Blade::render('<x-dealer-standee-sizes download-route="dealer.standee" />');
        foreach (['A3 297 × 420 mm', 'Standee 600 × 1600 mm', 'Standee 800 × 1800 mm'] as $label) {
            $this->assertStringContainsString($label.' · Chờ cập nhật mẫu', $html);
        }
        $this->assertStringNotContainsString('href=', $html);

        foreach (['a3', '600x1600', '800x1800'] as $size) {
            $this->actingAs($manager)->getJson(route('dealer.standee', ['size' => $size]))
                ->assertConflict()->assertJsonPath('message', 'Chờ cập nhật mẫu in.');
            $this->actingAs($admin)->getJson(route('admin.dealers.download', [$dealer, 'pdf', 'size' => $size]))
                ->assertConflict()->assertJsonPath('message', 'Chờ cập nhật mẫu in.');
        }
        $this->actingAs($manager)->getJson(route('dealer.standee', ['size' => 'a2']))->assertUnprocessable();
        $this->getJson(route('dealer.standee', ['size' => ['a4']]))->assertUnprocessable();
    }

    public static function largeFormats(): array
    {
        return [
            'A3' => ['a3', 3564, 5040, '841.890 1190.551'],
            '600 × 1600 mm' => ['600x1600', 3600, 9600, '1700.787 4535.433'],
            '800 × 1800 mm' => ['800x1800', 4800, 10800, '2267.717 5102.362'],
        ];
    }

    #[DataProvider('largeFormats')]
    public function test_configured_print_template_exports_correct_page_and_vector_qr(string $size, int $width, int $height, string $mediaBox): void
    {
        $manager = User::factory()->dealer()->create();
        $dealer = $manager->dealer;
        $dealer->update(['name' => 'Toyota Đại lý thử nghiệm']);
        $url = app(DealerProfile::class)->url($dealer);
        $filename = 'fixture-'.bin2hex(random_bytes(8)).'.jpg';
        $path = resource_path('standee/templates/'.$filename);
        File::ensureDirectoryExists(dirname($path));
        config(['dealer-standee.templates.'.$size => [
            'background' => $filename,
            'qr' => [30, 40, 70, 70],
            'dealer_name' => [30, 20, 220, 16, 24],
            'registration_url' => [30, 115, 220, 16, 14],
        ]]);

        try {
            $this->writeBackground($path, 297, 420);
            $endpoint = route('dealer.standee', ['size' => $size]);
            $this->actingAs($manager)->getJson($endpoint)->assertConflict();
            $this->writeBackground($path, $width, $height);
            $pdf = $this->get($endpoint)->assertOk()->assertHeader('Content-Type', 'application/pdf')
                ->assertHeader('Content-Disposition', 'attachment; filename="dealer-'.$dealer->id.'-standee-'.$size.'.pdf"')
                ->getContent();
            $this->assertStringContainsString('/MediaBox [0 0 '.$mediaBox.']', $pdf);
            $this->assertStringContainsString('/URI <'.bin2hex($url).'>', $pdf);
            $this->assertStringContainsString('/Width '.$width.' /Height '.$height.' /ColorSpace /DeviceRGB', $pdf);
            $this->assertStringContainsString('/Filter /DCTDecode', $pdf);
            $this->assertGreaterThan(100, substr_count($pdf, " 1 1 re\n"));
            $this->assertSame(3, substr_count($pdf, '/Subtype /Image'));
            $this->assertStringContainsString('size='.$size, Blade::render('<x-dealer-standee-sizes download-route="dealer.standee" />'));
        } finally {
            File::delete($path);
        }
    }

    private function writeBackground(string $path, int $width, int $height): void
    {
        $image = imagecreate($width, $height);
        imagecolorallocate($image, 230, 235, 240);
        $this->assertTrue(imagejpeg($image, $path));
    }
}
