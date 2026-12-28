<?php

namespace App\Services;

use App\Enums\AwardPeriod;
use App\Enums\AwardWinnerType;
use App\Models\Award;
use Illuminate\Database\Eloquent\Builder;

class PublicAwardResults
{
    public function query(): Builder
    {
        if (config('realistic_demo.retired') || app(ResetDemoRetirement::class)->isPresent()) {
            app(DemoDataGuard::class)->assertRetired();
        }

        // Internal titles, publishers and Sales snapshots never enter public view data.
        return Award::query()
            ->select(['id', 'period_type', 'period_start', 'period_end', 'published_at'])
            ->where('period_type', AwardPeriod::Monthly->value)
            ->whereNotNull('published_at')
            ->whereHas('winners', fn (Builder $query) => $query->where('winner_type', AwardWinnerType::Dealer->value));
    }

    public function withDealers(Builder $query): Builder
    {
        return $query->with(['winners' => fn ($winners) => $winners
            ->leftJoin('dealers', 'dealers.id', '=', 'award_winners.dealer_id')
            ->where('winner_type', AwardWinnerType::Dealer->value)
            ->select(['award_winners.award_id', 'award_winners.dealer_id', 'award_winners.rank', 'award_winners.score',
                'dealer_name_snapshot', 'dealer_code_snapshot', 'dealer_name_snapshot as winner_name_snapshot',
                'dealers.name as current_dealer_name', 'dealers.province as dealer_province'])
            ->orderBy('rank')]);
    }

    public function latest(): ?Award
    {
        return $this->withDealers($this->query())->orderByDesc('published_at')->orderByDesc('id')->first();
    }

    public function find(int $id): Award
    {
        return $this->withDealers($this->query())->findOrFail($id);
    }
}
