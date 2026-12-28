<?php

namespace App\Services;

use App\Models\CustomerSubmission;
use Illuminate\Database\Eloquent\Builder;

final class AdminSubmissionQueue
{
    public const TABS = ['pending' => 'Chờ xác minh', 'supplement' => 'Cần bổ sung',
        'group' => 'Chờ vào group', 'approved' => 'Đã xác minh', 'rejected' => 'Từ chối'];

    public static function maskPhone(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone ?? '');

        return strlen($digits) >= 9 && strlen($digits) <= 15 ? substr($digits, 0, 2).str_repeat('*', strlen($digits) - 6).substr($digits, -4) : '';
    }

    public static function maskPlate(?string $plate): string
    {
        return filled($plate) ? substr(SubmissionIntake::plate($plate), 0, 3).'-xxx.xx' : '';
    }

    public function filtered(array $filters): Builder
    {
        $query = CustomerSubmission::query();
        if (! empty($filters['dealer_id'])) {
            $query->where('customer_submissions.dealer_id', $filters['dealer_id']);
        }
        if (! empty($filters['sales_id'])) {
            $query->where('sales_id', $filters['sales_id']);
        }
        if (isset($filters['q']) && $filters['q'] !== '') {
            $search = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['q']).'%';
            $query->where(function ($query) use ($search) {
                foreach (['customer_name', 'phone', 'phone_normalized', 'license_plate', 'facebook_url'] as $field) {
                    $query->orWhereRaw($field." LIKE ? ESCAPE '!'", [$search]);
                }
            });
        }
        if (! empty($filters['submitted_from'])) {
            $query->where('submitted_at', '>=', CompetitionTime::storage(CompetitionTime::day($filters['submitted_from'])));
        }
        if (! empty($filters['submitted_to'])) {
            $query->where('submitted_at', '<', CompetitionTime::storage(CompetitionTime::day($filters['submitted_to'])->addDay()));
        }

        if (! empty($filters['source'])) {
            $query->where('source', $filters['source']);
        }

        return $query;
    }

    public function groups($query): array
    {
        $groups = array_fill_keys(array_keys(self::TABS), []);
        // Reuse the existing profile-bound evidence projection; no SQL guesses from raw group_progress.
        (clone $query)->select(['customer_submissions.id', 'status', 'facebook_url_normalized'])->chunkById(250, function ($rows) use (&$groups) {
            foreach (app(SalesCustomerList::class)->project($rows) as $id => $row) {
                $stage = $row['stage'];
                if ($stage === 'verified' || $stage === 'rejected') {
                    $groups[$stage === 'verified' ? 'approved' : 'rejected'][] = $id;
                } else {
                    // C01 pending remains the full moderation queue; workflow subsets may overlap it.
                    $groups['pending'][] = $id;
                    if (in_array($stage, ['supplement', 'group'], true)) {
                        $groups[$stage][] = $id;
                    }
                }
            }
        }, 'customer_submissions.id', 'id');

        return $groups;
    }
}
