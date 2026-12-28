<?php

namespace App\Http\Controllers;

use App\Enums\AwardPeriod;
use App\Services\PublicAwardResults;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AwardHistoryController extends Controller
{
    public function index(Request $request, PublicAwardResults $results): View
    {
        $history = $this->history($request, $results);

        return view('awards.index', [...$history, 'selectedAward' => $history['awards']->first()]);
    }

    public function show(Request $request, int $award, PublicAwardResults $results): View
    {
        // The same public query limits direct links to published monthly results.
        $selected = $results->find($award);

        return view('awards.show', [...$this->history($request, $results), 'award' => $selected, 'selectedAward' => $selected]);
    }

    private function history(Request $request, PublicAwardResults $results): array
    {
        // Accept old Weekly and Monthly URLs without changing the monthly scope.
        $request->validate(['period_type' => ['nullable', Rule::enum(AwardPeriod::class)], 'page' => ['nullable', 'integer', 'min:1']]);

        // Load the current public Dealer identity for each visible result in bulk.
        return ['awards' => $results->withDealers($results->query())->orderByDesc('period_start')->orderByDesc('id')->paginate(12)];
    }
}
