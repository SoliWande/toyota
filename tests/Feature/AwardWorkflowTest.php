<?php

namespace Tests\Feature;

use App\Models\Award;
use App\Models\AwardWinner;
use App\Models\CustomerSubmission;
use App\Models\User;
use App\Services\AwardResults;
use App\Services\CallAudit\FreezeClock;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\TestDatabase;
use Tests\TestCase;

class AwardWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        TestDatabase::assertIsolated();
    }

    public function test_c07_read_only_draft_uses_real_top_three_and_private_preview_without_fake_audit(): void
    {
        $award = Award::factory()->create(['period_start' => '2026-10-01', 'period_end' => '2026-11-01']);
        $admin = User::factory()->admin()->create();
        $sales = User::factory()->active()->create(['name' => 'PRIVATE_INTERNAL_SALES']);
        CustomerSubmission::factory()->approved()->create(['sales_id' => $sales->id, 'submitted_at' => '2026-10-15', 'customer_name' => 'PRIVATE_CUSTOMER']);
        $response = $this->actingAs($admin)->get(route('admin.awards.index', ['selected' => $award->id]))->assertOk()
            ->assertViewHas('selected', fn ($row) => $row->is($award))
            ->assertViewHas('dealers', fn ($rows) => count($rows) === 1 && $rows->first()['score'] === 1)
            ->assertSee($sales->dealer->name)->assertSee('01/11, 07:00')
            ->assertDontSee('PRIVATE_INTERNAL_SALES')->assertDontSee('PRIVATE_CUSTOMER')
            ->assertDontSee('Đang kiểm tra')->assertDontSee('Đang gọi')->assertDontSee('Vượt ngưỡng sai')->assertDontSee('Được đôn lên')
            ->assertDontSee('data-admin-toast', false)->assertSee('+ Tạo kỳ vinh danh')->assertSee('<dialog', false);
        $document = new \DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
        $xpath = new \DOMXPath($document);
        $this->assertSame(0, $xpath->query('//*[@class="ac-page"]//form')->length);
        $this->assertSame(1, $xpath->query('//a[@href="'.route('admin.awards.show', $award).'"]')->length);
        $this->assertSame(0, $xpath->query('//a[@href="'.route('awards.show', $award).'"]')->length);
        $this->assertSame(1, $xpath->query('//button[@disabled and contains(@class, "ac-publish")]')->length);
        $this->assertSame(1, $xpath->query('//button[contains(@class, "ac-call")]')->length);
        $this->assertSame(1, $xpath->query('//*[@data-award-dealer]')->length);
        $this->assertDatabaseCount('award_winners', 0);
        $this->assertNull($award->fresh()->published_at);
        $this->get(route('admin.awards.show', $award))->assertOk()->assertSee('PRIVATE_INTERNAL_SALES');
        $this->get(route('awards.show', $award))->assertNotFound();
        $this->postJson('/admin/awards/'.$award->id.'/publish', ['idempotency_key' => 'not-ready'])->assertStatus(409)->assertJsonPath('error', 'requires_top_level_transaction');
    }

    public function test_c07_published_period_reads_frozen_dealer_snapshot_and_keeps_internal_sales(): void
    {
        $admin = User::factory()->admin()->create();
        $award = Award::factory()->create();
        $dealer = AwardWinner::factory()->dealer()->create(['award_id' => $award->id, 'score' => 7, 'dealer_name_snapshot' => 'Historic Dealer']);
        AwardWinner::factory()->create(['award_id' => $award->id, 'winner_name_snapshot' => 'PRIVATE_HISTORIC_SALES']);
        $award->forceFill(['published_at' => now(), 'published_by' => $admin->id])->save();
        $before = $award->fresh()->getAttributes();
        $winners = $award->winners()->get()->toArray();
        $this->actingAs($admin)->post(route('admin.awards.store'), [
            'period_type' => 'monthly', 'period_date' => $award->period_start->toDateString(),
        ])->assertRedirect(route('admin.awards.index', ['selected' => $award->id]));
        $this->assertDatabaseCount('awards', 1);
        $dealer->dealer->update(['name' => 'Live Dealer renamed']);
        $this->actingAs($admin)->get(route('admin.awards.index', ['selected' => $award->id]))->assertOk()
            ->assertSee('Historic Dealer')->assertSee('Đã công bố')->assertDontSee('Live Dealer renamed')->assertDontSee('PRIVATE_HISTORIC_SALES')
            ->assertViewHas('dealers', fn ($rows) => $rows->count() === 1 && $rows->first()->score === 7);
        $this->get(route('admin.awards.show', $award))->assertOk()->assertSee('PRIVATE_HISTORIC_SALES');
        $this->assertSame($before, $award->fresh()->getAttributes());
        $this->assertSame($winners, $award->winners()->get()->toArray());
    }

    public function test_c07_rail_keeps_weekly_history_and_all_existing_periods_without_creating_any(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('admin.awards.index'))->assertOk()->assertViewHas('selected', null);
        $this->assertDatabaseCount('awards', 0);
        $week = Award::factory()->weekly()->create();
        for ($index = 0; $index < 21; $index++) {
            $date = now()->startOfMonth()->subMonths($index);
            Award::factory()->create(['period_start' => $date, 'period_end' => $date->copy()->addMonth()]);
        }
        $this->get(route('admin.awards.index'))->assertOk()->assertViewHas('awards', fn ($rows) => $rows->count() === 22);
        $this->get(route('admin.awards.index', ['period_type' => 'weekly', 'selected' => $week->id]))->assertOk()
            ->assertViewHas('awards', fn ($rows) => $rows->count() === 1)
            ->assertViewHas('selected', fn ($row) => $row->is($week));
        $this->assertDatabaseCount('awards', 22);
        $this->assertDatabaseCount('award_winners', 0);
        foreach ([User::factory()->dealer()->create(), User::factory()->admin()->create(['status' => 'blocked'])] as $actor) {
            $this->actingAs($actor)->getJson(route('admin.awards.index', ['selected' => $week->id]))->assertForbidden();
            $this->getJson(route('admin.awards.show', $week))->assertForbidden();
            $this->postJson(route('admin.awards.store'), ['period_type' => 'monthly', 'period_date' => '2026-10-01'])->assertForbidden();
        }
    }

    public function test_first_month_from_modal_opens_selected_draft_and_cannot_publish_before_vietnam_midnight(): void
    {
        $this->mock(FreezeClock::class)->shouldReceive('now')->andReturn(CarbonImmutable::parse('2026-12-31 16:59:59 UTC'));
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.awards.index'))
            ->assertOk()->assertSee('Chưa có kỳ vinh danh nào.')->assertSee('+ Tạo kỳ vinh danh')
            ->assertSee('name="month"', false)->assertSee('name="year"', false)->assertDontSee('name="title"', false);
        $input = ['month' => '12', 'year' => '2026', 'period_type' => 'monthly'];
        $response = $this->post(route('admin.awards.store'), $input)->assertSessionHasNoErrors();
        $award = Award::sole();
        $this->assertSame('Tháng 12/2026', $award->title);
        $this->assertSame('2026-12-31 17:00:00', $award->period_end->toDateTimeString());
        $url = route('admin.awards.index', ['selected' => $award->id]);
        $response->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('Tạo kỳ vinh danh thành công.')->assertSee('+ Tạo kỳ vinh danh')
            ->assertDontSee('Chưa có kỳ vinh danh nào.')->assertViewHas('selected', fn ($row) => $row->is($award))
            ->assertViewHas('publication', fn ($result) => ! $result['can_publish'] && in_array('period_not_ended', $result['blockers'], true));
        $this->post(route('admin.awards.store'), $input)->assertRedirect($url)
            ->assertSessionHas('award_notice', 'Kỳ vinh danh đã tồn tại. Đã mở kỳ hiện có.');
        $this->assertNull(Award::sole()->published_at);
    }

    #[DataProvider('draftPeriods')]
    public function test_admin_creates_canonical_draft_period_without_trusting_publication_or_winners(string $type, string $date, string $start, string $end): void
    {
        $this->actingAs(User::factory()->admin()->create())->post(route('admin.awards.store'), [
            'period_type' => $type, 'period_date' => $date,
            'published_at' => now(), 'published_by' => 999999, 'status' => 'published',
            'period_start' => '2000-01-01', 'period_end' => '2099-01-01', 'winners' => [['score' => 999]],
        ])->assertSessionHasNoErrors();
        $award = Award::sole();
        $this->assertSame($start, $award->period_start->format('Y-m-d H:i:s'));
        $this->assertSame($end, $award->period_end->format('Y-m-d H:i:s'));
        $this->assertSame('draft', $award->status);
        $this->assertNull($award->published_at);
        $this->assertNull($award->published_by);
        $this->assertDatabaseCount('award_winners', 0);
        $this->get(route('admin.awards.show', $award))->assertOk()->assertSee('Bản nháp — Preview');
    }

    public static function draftPeriods(): array
    {
        return [
            ['monthly', '2027-01-01', '2026-12-31 17:00:00', '2027-01-31 17:00:00'],
            ['monthly', '2026-10-31', '2026-09-30 17:00:00', '2026-10-31 17:00:00'],
        ];
    }

    public function test_creating_same_type_period_opens_existing_award_instead_of_duplicating_or_modifying_it(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post(route('admin.awards.store'), ['period_type' => 'monthly', 'period_date' => '2026-10-01', 'title' => 'First title']);
        $award = Award::sole();
        $this->post(route('admin.awards.store'), ['period_type' => 'monthly', 'period_date' => '2026-10-31', 'title' => 'Different title'])
            ->assertRedirect(route('admin.awards.index', ['selected' => $award->id]));
        $this->assertDatabaseCount('awards', 1);
        $this->assertSame('Tháng 10/2026', $award->fresh()->title);
    }

    public function test_preview_selects_top_three_sales_and_dealers_by_submitted_time_and_leaderboard_ties(): void
    {
        $award = Award::factory()->create(['period_start' => '2026-10-01', 'period_end' => '2026-11-01']);
        $participants = User::factory()->count(4)->active()->create();
        foreach ($participants as $index => $sales) {
            CustomerSubmission::factory()->count(4 - $index)->approved()->create([
                'sales_id' => $sales->id, 'submitted_at' => '2026-10-31 12:00:00', 'reviewed_at' => '2026-11-02 12:00:00',
            ]);
        }
        CustomerSubmission::factory()->count(10)->create(['sales_id' => $participants[3]->id, 'submitted_at' => '2026-10-15 12:00:00']);
        CustomerSubmission::factory()->count(10)->approved()->create(['sales_id' => $participants[3]->id, 'submitted_at' => '2026-11-01 00:00:00']);
        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.awards.show', $award))->assertOk();
        $preview = $response->viewData('preview');
        $this->assertSame($participants->take(3)->pluck('id')->all(), $preview['sales']->pluck('sales_id')->all());
        $this->assertSame($participants->take(3)->pluck('dealer_id')->all(), $preview['dealers']->pluck('dealer_id')->all());
        $this->assertSame([4, 3, 2], $preview['sales']->pluck('score')->all());
        $this->assertSame([1, 2, 3], $preview['dealers']->pluck('rank')->all());
        $this->assertDatabaseCount('award_winners', 0);
    }

    public function test_preview_fingerprint_changes_when_names_scores_or_winners_change(): void
    {
        $award = Award::factory()->create();
        $submission = CustomerSubmission::factory()->approved()->create();
        $results = app(AwardResults::class);
        $first = $results->fingerprint($award, $results->preview($award));
        $submission->sales->update(['name' => 'Changed name']);
        $this->assertNotSame($first, $results->fingerprint($award, $results->preview($award)));
    }

    public function test_weekly_preview_uses_monday_boundaries_even_when_approved_later(): void
    {
        $award = Award::factory()->weekly()->create(['period_start' => '2026-09-28', 'period_end' => '2026-10-05']);
        $sales = User::factory()->active()->create();
        foreach (['2026-09-28 00:00:00', '2026-10-04 23:59:59', '2026-09-27 23:59:59', '2026-10-05 00:00:00'] as $time) {
            CustomerSubmission::factory()->approved()->create(['sales_id' => $sales->id, 'submitted_at' => $time, 'reviewed_at' => '2026-10-10 12:00:00']);
        }
        $preview = app(AwardResults::class)->preview($award);
        $this->assertSame(2, $preview['sales']->first()['score']);
        $this->assertSame(2, $preview['dealers']->first()['score']);
    }

    public function test_award_preview_uses_earliest_achieved_score_for_ties(): void
    {
        $award = Award::factory()->create(['period_start' => '2026-10-01', 'period_end' => '2026-11-01']);
        $late = User::factory()->active()->create();
        $early = User::factory()->active()->create();
        CustomerSubmission::factory()->approved()->create(['sales_id' => $late->id, 'submitted_at' => '2026-10-02 10:00:00']);
        CustomerSubmission::factory()->approved()->create(['sales_id' => $early->id, 'submitted_at' => '2026-10-01 10:00:00']);
        $preview = app(AwardResults::class)->preview($award);
        $this->assertSame([$early->id, $late->id], $preview['sales']->pluck('sales_id')->all());
        $this->assertSame([$early->dealer_id, $late->dealer_id], $preview['dealers']->pluck('dealer_id')->all());
    }

    public function test_public_history_shows_current_dealer_name_and_hides_drafts_and_customer_data(): void
    {
        $draft = Award::factory()->weekly()->create(['title' => 'Secret draft']);
        $winner = AwardWinner::factory()->create(['winner_name_snapshot' => 'Historic Sales', 'dealer_name_snapshot' => 'Historic Dealer']);
        $award = $winner->award;
        $dealerWinner = AwardWinner::factory()->dealer()->create(['award_id' => $award->id, 'dealer_name_snapshot' => 'Historic Dealer']);
        $award->forceFill(['published_at' => now(), 'published_by' => User::factory()->admin()->create()->id])->save();
        CustomerSubmission::factory()->approved()->create([
            'sales_id' => $winner->sales_id, 'customer_name' => 'PrivateCustomerName', 'phone' => 'PrivateCustomerPhone',
            'notes' => 'PrivateCustomerNote', 'facebook_url' => 'https://facebook.com/private.customer',
        ]);
        $winner->sales->update(['name' => 'Live Sales renamed']);
        $dealerWinner->dealer->update(['name' => 'Live Dealer renamed']);
        $this->get(route('awards.index'))->assertOk()->assertSee(route('awards.show', $award))->assertDontSee($draft->title);
        $this->get(route('awards.show', $draft))->assertNotFound();
        $this->get(route('awards.show', $award))->assertOk()->assertDontSee('Historic Sales')->assertDontSee('Historic Dealer')
            ->assertDontSee('Live Sales renamed')->assertSee('Live Dealer renamed')
            ->assertDontSee('PrivateCustomerName')->assertDontSee('PrivateCustomerPhone')->assertDontSee('PrivateCustomerNote')
            ->assertDontSee('https://facebook.com/private.customer');
    }

    public function test_draft_creation_and_preview_require_active_admin(): void
    {
        $award = Award::factory()->create();
        $this->get(route('admin.awards.index'))->assertRedirect(route('login'));
        $this->get(route('admin.awards.show', $award))->assertRedirect(route('login'));
        $this->post(route('admin.awards.store'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->active()->create())->getJson(route('admin.awards.index'))->assertForbidden();
        $this->getJson(route('admin.awards.show', $award))->assertForbidden();
        $this->postJson(route('admin.awards.store'), ['period_type' => 'weekly', 'period_date' => '2026-10-01'])->assertForbidden();
    }

    public function test_weekly_and_invalid_draft_dates_are_rejected(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        foreach ([['period_type' => 'weekly'], ['period_type' => 'daily'], ['period_date' => '2026-02-30']] as $invalid) {
            $this->post(route('admin.awards.store'), array_merge(['period_type' => 'monthly', 'period_date' => '2026-10-01'], $invalid))
                ->assertSessionHasErrors(array_key_first($invalid));
        }
        $this->assertDatabaseCount('awards', 0);
    }

    public function test_public_filter_and_pagination_use_only_published_awards(): void
    {
        $admin = User::factory()->admin()->create();
        for ($index = 0; $index < 13; $index++) {
            $start = now()->startOfMonth()->subMonths($index);
            $award = Award::factory()->create([
                'period_start' => $start, 'period_end' => $start->copy()->addMonth(),
            ]);
            AwardWinner::factory()->dealer()->create(['award_id' => $award->id]);
            $award->forceFill(['published_at' => now(), 'published_by' => $admin->id])->save();
        }
        $this->get(route('awards.index', ['period_type' => 'monthly']))->assertOk()
            ->assertViewHas('awards', fn ($items) => $items->total() === 13 && $items->count() === 12);
        $this->get(route('awards.index', ['period_type' => 'monthly', 'page' => 2]))->assertOk()
            ->assertViewHas('awards', fn ($items) => $items->count() === 1);
        $this->get(route('awards.index', ['period_type' => 'weekly']))->assertOk()
            ->assertViewHas('awards', fn ($items) => $items->total() === 13 && $items->count() === 12);
    }
}
