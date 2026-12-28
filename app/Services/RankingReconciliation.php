<?php

namespace App\Services;

use App\Enums\AwardPeriod;
use App\Enums\LeaderboardPeriod;
use App\Models\Award;
use App\Models\CallAuditBatch;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Compare two calendars on the same approved population, ledger and tie-break. */
final class RankingReconciliation
{
    public function __construct(private LeaderboardService $ranking) {}

    public function report(?string $month): array
    {
        $keys = $month ? [$month] : $this->history();
        $periods = $conflicts = $moves = [];
        foreach ($keys as $key) {
            $periods[$key] = $this->period($key);
            foreach ($periods[$key]['transfers'] as $move) {
                $moves[$move['submission_id']] = $move;
            }
        }
        // Include both sides of every transfer touching the requested month.
        foreach ($moves as $move) {
            foreach ([$move['from'], $move['to']] as $key) {
                $periods[$key] ??= $this->period($key);
            }
        }
        ksort($periods);
        foreach ($periods as $key => $row) {
            foreach ($row['awards'] as $award) {
                if ($award['snapshot_conflict']) {
                    $conflicts[] = ['month' => $key, 'projected_top3' => $row['top3_after'],
                        'conflicting_batch_ids' => $row['conflicting_batch_ids']] + $award;
                }
            }
        }
        ksort($moves);

        return ['storage' => config('app.timezone'), 'calendar' => config('app.business_timezone'),
            'requested' => $month ?? 'all', 'moved_count' => count($moves), 'moved_ids' => array_keys($moves),
            'periods' => $periods, 'published_conflicts' => $conflicts];
    }

    private function history(): array
    {
        $span = $this->ranking->approvedSubmissions(null, null)
            ->selectRaw('MIN(submissions.submitted_at) AS earliest, MAX(submissions.submitted_at) AS latest')->first();
        $keys = [];
        if ($span->earliest !== null) {
            $first = CarbonImmutable::parse($span->earliest, config('app.timezone'))->startOfMonth();
            $last = CompetitionTime::local(CarbonImmutable::parse($span->latest, config('app.timezone')))->format('Y-m');
            for ($cursor = $first; $cursor->format('Y-m') <= $last; $cursor = $cursor->addMonth()) {
                $keys[] = $cursor->format('Y-m');
            }
        }
        foreach (Award::where('period_type', AwardPeriod::Monthly)->get(['period_start']) as $award) {
            $keys[] = CompetitionTime::local($award->period_start)->format('Y-m');
        }
        foreach (['dealer_penalty_entries', 'call_audit_batches', 'award_publications'] as $table) {
            $keys = array_merge($keys, DB::table($table)->distinct()->pluck('monthly_scope_key')->all());
        }

        return array_unique($keys);
    }

    private function period(string $key): array
    {
        $calendar = CompetitionTime::month($key);
        [$start, $end] = $this->ranking->bounds(LeaderboardPeriod::Month, $calendar);
        $old = CarbonImmutable::createFromFormat('!Y-m', $key, config('app.timezone'));
        $before = $this->ranking->monthlyDealers($old, $old->addMonth())->get()->keyBy('id');
        $after = $this->ranking->dealers(LeaderboardPeriod::Month, $calendar)->get()->keyBy('id');
        $transfers = [];
        foreach ([[$start, $old], [$end, $old->addMonth()]] as [$localEdge, $oldEdge]) {
            if ($localEdge->equalTo($oldEdge)) {
                continue;
            }
            $rows = $this->ranking->approvedSubmissions($localEdge, $oldEdge)
                ->orderBy('submissions.id')->get(['submissions.id', 'submissions.dealer_id']);
            foreach ($rows as $row) {
                $transfers[] = ['submission_id' => (int) $row->id, 'dealer_id' => (int) $row->dealer_id,
                    'from' => $oldEdge->subMonth()->format('Y-m'), 'to' => $oldEdge->format('Y-m')];
            }
        }
        $dealers = [];
        foreach ($after->union($before) as $id => $row) {
            $a = $before->get($id);
            $b = $after->get($id);
            $dealers[] = ['dealer_id' => $id, 'code' => $row->code, 'name' => $row->name,
                'count_before' => (int) ($a->raw_score ?? 0), 'count_after' => (int) ($b->raw_score ?? 0),
                'penalty' => (int) $row->penalty_points, 'score_before' => (int) ($a->score ?? 0),
                'score_after' => (int) ($b->score ?? 0), 'delta' => (int) ($b->score ?? 0) - (int) ($a->score ?? 0),
                'rank_before' => $a?->rank, 'rank_after' => $b?->rank];
        }
        $top = static fn ($rows) => $rows->take(3)->values()->map(fn ($row) => [
            'dealer_id' => (int) $row->id, 'rank' => (int) $row->rank, 'score' => (int) $row->score,
        ])->all();
        $previous = $top($before);
        $projected = $top($after);
        $batches = CallAuditBatch::where('monthly_scope_key', $key)->where('lifecycle_state', 'frozen')
            ->orderBy('id')->get();
        $incompatible = $batches->filter(fn ($batch) => ! $batch->period_start->equalTo($start)
            || ! $batch->period_end->equalTo($end))->pluck('id')->all();
        $awards = [];
        foreach (Award::where('period_type', AwardPeriod::Monthly)->where('period_start', '>=', $start)
            ->where('period_start', '<', $end)->orderBy('id')->get() as $award) {
            $locked = $award->published_at !== null;
            $snapshot = $award->winners()->where('winner_type', 'dealer')->orderBy('rank')
                ->get(['dealer_id', 'rank', 'score'])->map(fn ($winner) => [
                    'dealer_id' => (int) $winner->dealer_id, 'rank' => (int) $winner->rank, 'score' => (int) $winner->score,
                ])->all();
            // C07 also freezes internal Sales winners. Compare IDs only, without staff PII.
            $salesConflict = false;
            if ($locked) {
                $sales = $this->ranking->salesForRange($start, $end)->limit(3)->get()
                    ->map(fn ($row) => [(int) $row->id, (int) $row->rank, (int) $row->score])->all();
                $salesConflict = $sales !== $award->winners()->where('winner_type', 'sales')->orderBy('rank')
                    ->get(['sales_id', 'rank', 'score'])->map(fn ($row) => [(int) $row->sales_id, $row->rank, $row->score])->all();
            }
            $covered = [];
            $empty = [];
            foreach ($batches->where('award_id', $award->id)->where('purpose', CallAuditBatch::PURPOSE_AWARD) as $batch) {
                foreach ($batch->strata_snapshot_encrypted as $stratum) {
                    $covered[] = (int) $stratum['dealer_id'];
                    if ($stratum['actual_count'] === 0) {
                        $empty[] = (int) $stratum['dealer_id'];
                    }
                }
            }
            $awards[] = ['award_id' => $award->id, 'status' => $locked ? 'published' : 'draft',
                'calendar_conflict' => ! $award->period_start->equalTo($start) || ! $award->period_end->equalTo($end),
                'snapshot_top3' => $snapshot, 'snapshot_conflict' => $locked && ($snapshot !== $projected || $salesConflict),
                'dealer_snapshot_changed' => $locked && $snapshot !== $projected, 'sales_snapshot_changed' => $salesConflict,
                'empty_sample_dealer_ids' => array_values(array_intersect(array_column($projected, 'dealer_id'), $empty)),
                'supplemental_dealer_ids' => array_values(array_diff(array_column($projected, 'dealer_id'), $covered))];
        }

        return ['month' => $key, 'start' => $start->toIso8601String(), 'end_exclusive' => $end->toIso8601String(),
            'publication' => array_column($awards, 'status') ?: ['none'], 'awards' => $awards,
            'conflicting_batch_ids' => $incompatible, 'dealers' => $dealers, 'top3_before' => $previous,
            'top3_after' => $projected, 'top3_changed' => $previous !== $projected,
            'top3_order_changed' => array_column($previous, 'dealer_id') !== array_column($projected, 'dealer_id'),
            'moved_count' => count($transfers), 'transfers' => $transfers];
    }
}
