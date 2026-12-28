<?php

namespace App\Http\Controllers;

use App\Models\ProgramSetting;
use Illuminate\Http\Response;

final class CampaignRulesController extends Controller
{
    public function __invoke(): Response
    {
        $document = require resource_path('content/campaign-rules.php');
        $program = ProgramSetting::current();
        $period = $program->displayPeriod();
        if ($period !== null) {
            array_unshift($document['sections'], ['id' => 'thoi-gian', 'title' => 'Thời gian', 'body' => $period]);
        }
        if ($program->prize_details !== null) {
            $document['sections'][] = ['id' => 'giai-thuong', 'title' => 'Giải thưởng', 'body' => $program->prize_details];
        }
        if ($program->hotline !== null) {
            $document['sections'][] = ['id' => 'lien-he', 'title' => 'Liên hệ', 'body' => 'Hotline '.$program->hotline];
        }

        return response()->view('campaign.rules', compact('document', 'period'))
            ->header('Cache-Control', 'no-store, private')->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
