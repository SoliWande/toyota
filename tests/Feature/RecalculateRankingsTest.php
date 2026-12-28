<?php

namespace Tests\Feature;

use App\Models\Award;
use App\Models\AwardWinner;
use App\Models\CustomerSubmission;
use App\Models\User;
use App\Services\AwardPublicationReadiness;
use App\Services\CompetitionTime;
use App\Services\RankingReconciliation;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class RecalculateRankingsTest extends TestCase
{
    use DatabaseTransactions;

    private function source(string $utc): CustomerSubmission
    {
        return CustomerSubmission::factory()->approved()->create(['submitted_at' => $utc, 'reviewed_at' => '2027-02-05']);
    }

    public function test_month_transition_is_consistent_between_public_admin_and_filter(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-31 17:00:00Z'));
        $last = $this->source('2026-12-31 16:59:59');
        $first = $this->source('2026-12-31 17:00:00');
        $public = $this->get(route('leaderboard'))->assertOk()->assertSeeText(CompetitionTime::LABEL)
            ->assertSeeText('01/01/2027')->assertSeeText('31/01/2027');
        $admin = $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))
            ->assertOk()->assertSeeText(CompetitionTime::LABEL);
        $this->assertEquals($public->viewData('topDealers')->all(), $admin->viewData('topDealers')->all());
        $this->assertSame($first->dealer_id, $admin->viewData('topDealers')->sole()->id);
        $this->assertSame(1, $admin->viewData('overview')['approved_month']);
        $this->get($admin->viewData('statLinks')['month_submissions'])->assertOk()
            ->assertViewHas('submissions', fn ($rows) => $rows->pluck('id')->all() === [$first->id]);
        $this->get(route('admin.submissions.show', $last))->assertOk()->assertSeeText('31/12/2026 23:59');
    }

    public function test_default_dry_run_apply_and_repeat_use_same_source_and_both_months(): void
    {
        $this->source('2026-12-31 16:59:59');
        $moved = $this->source('2026-12-31 17:00:00');
        CustomerSubmission::factory()->create(['submitted_at' => '2026-12-31 17:00:01']);
        $before = DB::table('customer_submissions')->orderBy('id')->get()->toJson();
        foreach (['2026-12', '2027-01', '2027-02'] as $key) {
            Cache::put('leaderboard:month:'.$key, 'stale');
        }
        $this->assertSame(0, Artisan::call('toyota:recalculate-rankings'));
        $output = Artisan::output();
        $this->assertStringContainsString('DRY-RUN', $output);
        $this->assertStringNotContainsString($moved->customer_name, $output);
        $this->assertTrue(Cache::has('leaderboard:month:2026-12'));
        $this->assertSame($before, DB::table('customer_submissions')->orderBy('id')->get()->toJson());
        $service = app(RankingReconciliation::class);
        $report = $service->report('2026-12');
        $this->assertSame([$moved->id], $report['moved_ids']);
        $this->assertSame(['2026-12', '2027-01'], array_keys($report['periods']));
        foreach (['2026-12' => [2, 1], '2027-01' => [0, 1]] as $key => [$old, $new]) {
            $rows = collect($report['periods'][$key]['dealers']);
            $this->assertSame([$old, $new], [$rows->sum('count_before'), $rows->sum('count_after')]);
        }
        foreach ([1, 2] as $run) {
            $this->artisan('toyota:recalculate-rankings --month=2026-12 --apply')->assertSuccessful();
            $this->assertSame($report, $service->report('2026-12'));
        }
        $this->assertFalse(Cache::has('leaderboard:month:2026-12'));
        $this->assertFalse(Cache::has('leaderboard:month:2027-01'));
        $this->assertTrue(Cache::has('leaderboard:month:2027-02'));
        $this->assertSame($before, DB::table('customer_submissions')->orderBy('id')->get()->toJson());
    }

    public function test_locked_snapshot_conflict_is_exported_separately_and_never_republished(): void
    {
        $source = $this->source('2026-12-31 17:00:00');
        $admin = User::factory()->admin()->create();
        $award = Award::factory()->create(['period_type' => 'monthly', 'period_start' => '2027-01-01', 'period_end' => '2027-02-01']);
        $this->assertContains('calendar_conflict', app(AwardPublicationReadiness::class)->read($admin, $award->id)['blockers']);
        $winner = AwardWinner::factory()->dealer()->create(['award_id' => $award->id]);
        $award->forceFill(['published_at' => '2027-02-02 18:10:00', 'published_by' => $admin->id])->save();
        $this->get(route('awards.show', $award))->assertOk()->assertSee('03/02/2027 01:10');
        $this->actingAs($admin)->get(route('admin.awards.show', $award))->assertOk()->assertSee('03/02/2027 01:10');
        $this->assertSame(0, Artisan::call('toyota:recalculate-rankings --all --apply --export'));
        $dir = collect(explode("\n", Artisan::output()))->first(fn ($line) => str_starts_with($line, storage_path('app/private/rankings/')));
        $this->assertNotNull($dir);
        $dir = trim($dir);
        try {
            $conflict = File::json($dir.'/published-conflicts.json')[0];
            $this->assertSame('2027-01', $conflict['month']);
            $this->assertSame([$source->dealer_id], $conflict['supplemental_dealer_ids']);
            $this->assertSame($winner->dealer_id, $conflict['snapshot_top3'][0]['dealer_id']);
            $this->assertSame($source->dealer_id, $conflict['projected_top3'][0]['dealer_id']);
            $this->assertSame($winner->id, $award->winners()->sole()->id);
            $this->assertSame('2027-02-02 18:10:00', $award->fresh()->published_at->toDateTimeString());
            $this->assertDatabaseCount('call_audit_batches', 0);
        } finally {
            File::delete([$dir.'/published-conflicts.json', $dir.'/rankings.json']);
            rmdir($dir);
        }
    }

    public function test_invalid_options_fail_before_reconciliation(): void
    {
        foreach (['--month=2026-13', '--month=2026-12 --all', '--apply --dry-run'] as $flags) {
            $this->artisan('toyota:recalculate-rankings '.$flags)->assertExitCode(2);
        }
    }

    public function test_mysql_lock_excludes_concurrent_runs_and_failure_keeps_cache(): void
    {
        $db = DB::connection();
        $key = 'toyota:rankings:'.substr(hash('sha256', $db->getDatabaseName()), 0, 40);
        config(['database.connections.rank_observer' => $db->getConfig()]);
        $other = DB::connection('rank_observer');
        Cache::put('leaderboard:month:2026-12', 'original');
        try {
            $this->assertSame(1, (int) $other->selectOne('SELECT GET_LOCK(?, 0) AS acquired', [$key])->acquired);
            $this->artisan('toyota:recalculate-rankings --month=2026-12 --apply')->assertFailed();
        } finally {
            $other->selectOne('SELECT RELEASE_LOCK(?)', [$key]);
            DB::purge('rank_observer');
        }
        $depth = $db->transactionLevel();
        $fail = true;
        $db->beforeExecuting(function ($sql) use (&$fail) {
            if ($fail && str_contains($sql, 'dealer_penalty_entries')) {
                $fail = false;
                throw new \RuntimeException('Simulated interruption');
            }
        });
        $this->artisan('toyota:recalculate-rankings --month=2026-12 --apply')->assertFailed();
        $this->assertFalse($fail);
        $this->assertSame($depth, $db->transactionLevel());
        $this->assertSame(1, (int) $db->selectOne('SELECT IS_FREE_LOCK(?) AS available', [$key])->available);
        $this->assertSame('original', Cache::get('leaderboard:month:2026-12'));
    }
}
