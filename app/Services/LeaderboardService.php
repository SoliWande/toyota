<?php

namespace App\Services;

use App\Enums\LeaderboardPeriod;
use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Services\CallAudit\MonthlyDealerScores;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class LeaderboardService
{
    public function bounds(LeaderboardPeriod $period, ?CarbonImmutable $at = null): array
    {
        $at = CompetitionTime::local($at ?? CarbonImmutable::now());

        $calendar = match ($period) {
            LeaderboardPeriod::Week => [$at->startOfWeek(CarbonImmutable::MONDAY), $at->startOfWeek(CarbonImmutable::MONDAY)->addWeek()],
            LeaderboardPeriod::Month => [$at->startOfMonth(), $at->startOfMonth()->addMonth()],
            LeaderboardPeriod::AllTime => [null, null],
        };

        // Query builders and frozen manifests expect storage wall times, not local dates.
        return array_map(fn ($edge) => $edge ? CompetitionTime::storage($edge) : null, $calendar);
    }

    public function sales(LeaderboardPeriod $period, ?CarbonImmutable $at = null): Builder
    {
        return $this->ranked($this->salesScores(...$this->bounds($period, $at)), ['id', 'name', 'dealer_name', 'score']);
    }

    public function dealers(LeaderboardPeriod $period, ?CarbonImmutable $at = null): Builder
    {
        if ($period === LeaderboardPeriod::Month) {
            return $this->dealersForRange(...$this->bounds($period, $at));
        }

        return $this->ranked($this->dealerScores(...$this->bounds($period, $at)), ['id', 'name', 'code', 'province', 'score']);
    }

    public function salesRank(int $salesId, LeaderboardPeriod $period = LeaderboardPeriod::AllTime, ?CarbonImmutable $at = null): ?int
    {
        $rank = DB::query()->fromSub($this->sales($period, $at), 'ranked_sales')->where('id', $salesId)->value('rank');

        return $rank === null ? null : (int) $rank;
    }

    public function salesForRange(CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        return $this->ranked($this->salesScores($start, $end), ['id', 'name', 'dealer_id', 'dealer_name', 'dealer_code', 'score']);
    }

    public function dealersForRange(CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        [$monthlyStart, $monthlyEnd] = $this->bounds(LeaderboardPeriod::Month, $start);
        if ($start->equalTo($monthlyStart) && $end->equalTo($monthlyEnd)) {
            return $this->monthlyDealers($start, $end);
        }

        return $this->ranked($this->dealerScores($start, $end), ['id', 'name', 'code', 'province', 'score']);
    }

    /** Also used to replay the previous calendar with its original ledger scope. */
    public function monthlyDealers(CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        return $this->ranked(app(MonthlyDealerScores::class)->scores($this->dealerScores($start, $end), CompetitionTime::local($start)),
            ['id', 'name', 'code', 'province', 'score', 'raw_score', 'penalty_points', 'net_score', 'display_score']);
    }

    private function ranked(Builder $scores, array $columns): Builder
    {
        return DB::query()->fromSub($scores, 'scores')->select($columns)
            ->selectRaw('ROW_NUMBER() OVER (ORDER BY score DESC, achieved_at ASC, id ASC) AS `rank`')
            ->orderBy('rank');
    }

    public function salesScores(?CarbonImmutable $start = null, ?CarbonImmutable $end = null): Builder
    {
        return $this->approvedSubmissions($start, $end)
            ->join('dealers', 'dealers.id', '=', 'users.dealer_id')
            ->select(['users.id', 'users.name', 'dealers.id as dealer_id', 'dealers.name as dealer_name', 'dealers.code as dealer_code'])
            ->selectRaw('COUNT(*) AS score, MAX(submissions.submitted_at) AS achieved_at')
            ->groupBy('users.id', 'users.name', 'dealers.id', 'dealers.name', 'dealers.code');
    }

    public function dealerScores(?CarbonImmutable $start = null, ?CarbonImmutable $end = null): Builder
    {
        return $this->approvedSubmissions($start, $end)
            ->join('dealers', 'dealers.id', '=', 'submissions.dealer_id')
            ->select(['dealers.id', 'dealers.name', 'dealers.code', 'dealers.province'])
            ->selectRaw('COUNT(*) AS score, MAX(submissions.submitted_at) AS achieved_at')
            ->groupBy('dealers.id', 'dealers.name', 'dealers.code', 'dealers.province');
    }

    public function approvedSubmissions(?CarbonImmutable $start, ?CarbonImmutable $end): Builder
    {
        if (($start === null) !== ($end === null) || ($start !== null && $start >= $end)) {
            throw new InvalidArgumentException('Leaderboard range requires both boundaries and a positive duration.');
        }

        $query = DB::table('customer_submissions as submissions')
            ->leftJoin('users', 'users.id', '=', 'submissions.sales_id')
            ->where(fn ($query) => $query->where('users.role', UserRole::Sales->value)
                ->orWhere(fn ($query) => $query->where('submissions.source', 'dealer_qr')->whereNull('submissions.sales_id')))
            ->where('submissions.status', SubmissionStatus::Approved->value);

        if ($start !== null) {
            // MySQL DATETIME values follow the application timezone used when submitting.
            $timezone = config('app.timezone');
            $query->where('submissions.submitted_at', '>=', $start->setTimezone($timezone)->format('Y-m-d H:i:s'))
                ->where('submissions.submitted_at', '<', $end->setTimezone($timezone)->format('Y-m-d H:i:s'));
        }

        return app(DemoSubmissionScope::class)->apply($query, 'submissions.id');
    }
}
