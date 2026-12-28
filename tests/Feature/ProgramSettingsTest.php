<?php

namespace Tests\Feature;

use App\Models\Dealer;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Tests\Support\TestDatabase;
use Tests\TestCase;

class ProgramSettingsTest extends TestCase
{
    use DatabaseTransactions {
        beginDatabaseTransaction as private beginTestTransaction;
    }

    public function beginDatabaseTransaction(): void
    {
        TestDatabase::assertIsolated();
        $this->beginTestTransaction();
    }

    public function test_empty_settings_hide_public_sections_and_admin_can_open_the_form(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertDontSee('[Chờ TMV]')->assertDontSee('Thời gian chương trình')->assertDontSee('Giải thưởng')
            ->assertDontSee('Liên hệ hỗ trợ')->assertDontSee('Hotline');
        $this->get(route('campaign.rules'))->assertOk()
            ->assertDontSee('rules-thoi-gian')->assertDontSee('rules-giai-thuong')->assertDontSee('rules-lien-he')
            ->assertDontSee('1900 xxxx')->assertDontSee('31/01/2027');
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.program-settings.edit'))
            ->assertOk()->assertSee('Quản trị / Cấu hình chương trình')->assertSee('Lưu cấu hình');
        $this->assertDatabaseCount('program_settings', 0);
    }

    public function test_admin_can_save_reuse_and_clear_all_display_values_without_affecting_dealer_phone(): void
    {
        $admin = User::factory()->admin()->create();
        $dealer = Dealer::factory()->create(['phone' => '0901234567']);
        $payload = [
            'starts_at' => '2027-01-01T00:10',
            'ends_at' => '2027-02-01T00:00',
            'prize_details' => "Giải nhất & quà tặng\n<em>Tháng Một</em>",
            'hotline' => '1900 1234',
        ];
        $this->actingAs($admin)->followingRedirects()->put(route('admin.program-settings.update'), $payload)
            ->assertOk()->assertSee('Đã lưu cấu hình chương trình.')->assertSee('value="2027-01-01T00:10"', false);
        $this->assertDatabaseHas('program_settings', [
            'id' => 1, 'starts_at' => '2026-12-31 17:10:00', 'ends_at' => '2027-01-31 17:00:00', 'hotline' => '19001234',
        ]);
        $this->get(route('home'))->assertOk()->assertSee('01/01/2027 00:10 – 01/02/2027 00:00')
            ->assertSee($payload['prize_details'])->assertDontSee('<em>Tháng Một</em>', false)
            ->assertSee('href="tel:19001234"', false);
        $this->get(route('campaign.rules'))->assertOk()->assertSee('rules-thoi-gian')->assertSee('rules-giai-thuong')
            ->assertSee('rules-lien-he')->assertSee('01/01/2027 00:10 – 01/02/2027 00:00')->assertSee($payload['prize_details'])
            ->assertSee('href="tel:19001234"', false);
        $this->get(route('campaign.privacy'))->assertOk()->assertSee('href="tel:19001234"', false);
        $this->get(route('dealers.profile', $dealer->slug))->assertOk()
            ->assertSee('href="tel:0901234567"', false)->assertSee('href="tel:19001234"', false);

        $this->put(route('admin.program-settings.update'), array_fill_keys(array_keys($payload), ''))->assertRedirect();
        $this->assertDatabaseCount('program_settings', 1);
        $this->assertDatabaseHas('program_settings', ['id' => 1, ...array_fill_keys(array_keys($payload), null)]);
        $this->get(route('home'))->assertOk()->assertDontSee('Giải thưởng')->assertDontSee('Thời gian chương trình')->assertDontSee('19001234');
        $this->get(route('campaign.rules'))->assertOk()->assertDontSee('rules-thoi-gian')
            ->assertDontSee('rules-giai-thuong')->assertDontSee('rules-lien-he')->assertDontSee('19001234');
        $this->get(route('dealers.profile', $dealer->slug))->assertOk()
            ->assertSee('href="tel:0901234567"', false)->assertDontSee('19001234');
    }

    public function test_partial_settings_display_each_available_field_independently(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $url = route('admin.program-settings.update');
        $this->put($url, ['starts_at' => '2027-01-05T08:00'])->assertRedirect();
        $this->get(route('home'))->assertOk()->assertSee('Bắt đầu 05/01/2027 08:00')->assertDontSee('Kết thúc')->assertDontSee('Giải thưởng');
        $this->put($url, ['ends_at' => '2027-02-01T18:00', 'prize_details' => 'Quà lưu niệm'])->assertRedirect();
        $this->get(route('home'))->assertOk()->assertSee('Kết thúc 01/02/2027 18:00')->assertSee('Quà lưu niệm')
            ->assertDontSee('Bắt đầu 05/01/2027')->assertDontSee('Hotline');
        $this->get(route('campaign.rules'))->assertOk()->assertSee('Kết thúc 01/02/2027 18:00')->assertSee('Quà lưu niệm')->assertDontSee('rules-lien-he');
    }

    public function test_invalid_dates_or_hotline_show_errors_without_saving(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->from(route('admin.program-settings.edit'))
            ->put(route('admin.program-settings.update'), ['starts_at' => '2027-01-02T08:00', 'ends_at' => '2027-01-01T08:00', 'hotline' => '1900 xxxx'])
            ->assertSessionHasErrors(['ends_at', 'hotline']);
        $this->get(route('admin.program-settings.edit'))->assertOk()->assertSee('Chưa lưu được cấu hình')
            ->assertSee('Thời gian kết thúc phải sau thời gian bắt đầu.');
        $this->putJson(route('admin.program-settings.update'), ['starts_at' => '2027-02-30T08:00', 'prize_details' => ['a']])
            ->assertUnprocessable()->assertJsonValidationErrors(['starts_at', 'prize_details']);
        $this->assertDatabaseCount('program_settings', 0);
    }

    public function test_only_active_admins_can_open_and_update_settings(): void
    {
        $edit = route('admin.program-settings.edit');
        $update = route('admin.program-settings.update');
        $this->get($edit)->assertRedirect(route('login'));
        $this->put($update)->assertRedirect(route('login'));
        foreach ([User::factory()->active()->create(), User::factory()->dealer()->create(), User::factory()->admin()->create(['status' => 'blocked'])] as $user) {
            $this->actingAs($user)->getJson($edit)->assertForbidden();
            $this->putJson($update, ['hotline' => '19001234'])->assertForbidden();
        }
        $this->assertDatabaseCount('program_settings', 0);
    }

    public function test_failed_database_save_shows_an_error_toast_and_retains_previous_settings(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.program-settings.update'), ['hotline' => '19001234'])->assertRedirect();
        Exceptions::fake();
        DB::connection()->beforeExecuting(static function (string $sql): void {
            if (str_starts_with($sql, 'insert into `program_settings`')) {
                throw new QueryException('mysql', $sql, [], new \RuntimeException('Simulated settings write failure'));
            }
        });

        $this->followingRedirects()->put(route('admin.program-settings.update'), ['hotline' => '19005678'])
            ->assertOk()->assertSee('Không lưu được cấu hình. Vui lòng thử lại.')
            ->assertSee('value="19005678"', false)->assertDontSee('Đã lưu cấu hình chương trình.');
        $this->assertDatabaseHas('program_settings', ['id' => 1, 'hotline' => '19001234']);
    }
}
