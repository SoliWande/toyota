<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

final class DemoAccountAudit
{
    public function details(array $plan, bool $checkPasswords): array
    {
        $verified = $plan['ids'];
        $queries = app(DemoDataGuard::class)->queries();
        $seedAccountIds = array_flip($queries['users']->pluck('id')->map(fn ($id) => (int) $id)->all());
        $ownedUserIds = array_flip($verified['users']);
        $devAdminEmail = config('development.admin.email');
        $references = [
            'development_admin' => config('development.admin.password'),
            'development_demo' => config('development.demo_password'),
            'realistic_demo' => config('realistic_demo.password'),
        ];
        $configured = array_filter($references, fn ($value) => is_string($value) && $value !== '');
        $verifiedAccounts = [];
        $reviewAccounts = [];
        $remainingActiveAdmins = [];
        $checked = 0;
        $unverifiable = 0;
        $columns = ['id', 'role', 'status', 'name', 'email'];
        if ($checkPasswords && $configured !== []) {
            $columns[] = 'password';
        }

        foreach (DB::table('users')->select($columns)->lazyById() as $account) {
            $id = (int) $account->id;
            $summary = ['id' => $id, 'role' => $account->role, 'status' => $account->status];
            $reasons = [];
            if (isset($seedAccountIds[$id])
                || (is_string($devAdminEmail) && $devAdminEmail !== '' && strcasecmp($devAdminEmail, $account->email) === 0)) {
                $reasons[] = 'seeder_identity_marker';
            }
            if (preg_match('/\b(?:demo|test)\b|thử nghiệm|kiểm thử/iu', $account->name)) {
                $reasons[] = 'demo_or_test_name';
            }

            $matches = [];
            if ($checkPasswords && $configured !== []) {
                try {
                    foreach ($configured as $source => $reference) {
                        if (Hash::check($reference, $account->password)) {
                            $matches[] = $source;
                        }
                    }
                    $checked++;
                } catch (RuntimeException|\ValueError) {
                    $unverifiable++;
                }
            }
            if ($matches !== []) {
                $reasons[] = 'configured_seeder_password_match';
            }

            if (isset($ownedUserIds[$id])) {
                $verifiedAccounts[] = $summary + ['reasons' => ['verified_cleanup_manifest', ...$reasons], 'password_matches' => $matches];
            } else {
                if ($account->role === 'admin' && $account->status === 'active') {
                    $remainingActiveAdmins[] = $id;
                }
                if ($reasons !== []) {
                    $reviewAccounts[] = $summary + ['reasons' => $reasons, 'password_matches' => $matches];
                }
            }
        }

        return [
            'verified' => [
                'accounts' => $this->group($verifiedAccounts, 'verified_cleanup_manifest'),
                'customer_submissions' => $this->group($verified['customer_submissions'], 'verified_cleanup_manifest'),
                'moderation_reviews' => $this->group($verified['moderation_reviews'], 'verified_cleanup_manifest'),
            ],
            'review_only' => [
                'accounts' => $this->group($reviewAccounts, 'operator_review_preserve'),
                'customer_submissions' => $this->group($this->ids($queries['customer_submissions']->whereNotIn('id', $verified['customer_submissions'])), 'unverified_demo_marker_preserve'),
                'awards' => $this->group($this->ids($queries['awards']), 'award_snapshot_preserve'),
                'remaining_active_admin_ids_to_confirm' => $remainingActiveAdmins,
            ],
            'seeder_password_check' => [
                'requested' => $checkPasswords,
                'configured_sources' => array_keys($configured),
                'missing_sources' => array_keys(array_diff_key($references, $configured)),
                'accounts_checked' => $checked,
                'accounts_unverifiable' => $unverifiable,
            ],
            'demo_settings' => [
                'enabled' => (bool) config('realistic_demo.enabled'),
                'allow_production' => (bool) config('realistic_demo.allow_production'),
                'include_in_metrics' => (bool) config('realistic_demo.include_in_metrics'),
                'retired' => (bool) config('realistic_demo.retired'),
            ],
        ];
    }

    private function ids(Builder $query): array
    {
        return $query->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    private function group(array $records, string $reason): array
    {
        return ['count' => count($records), 'reason' => $reason, 'records' => $records];
    }
}
