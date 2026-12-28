<?php

namespace App\Console\Commands;

use App\Services\RankingReconciliation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Throwable;

final class RecalculateRankings extends Command
{
    protected $signature = 'toyota:recalculate-rankings
        {--dry-run : Read only (default)}
        {--apply : Invalidate monthly cache keys after successful reconciliation}
        {--month= : YYYY-MM, including adjacent periods affected by transfers}
        {--all : All historical months (default)}
        {--export : Save private JSON and a separate published conflict report}';

    protected $description = 'Compare legacy and Vietnam rankings without changing source records or frozen results';

    public function handle(RankingReconciliation $reconciliation): int
    {
        $month = $this->option('month');
        $apply = $this->option('apply');
        if (($apply && $this->option('dry-run')) || ($month !== null && ($this->option('all')
            || ! preg_match('/^[1-9]\d{3}-(0[1-9]|1[0-2])$/D', $month)))) {
            $this->error('Chọn một chế độ và một phạm vi hợp lệ (YYYY-MM hoặc --all).');

            return self::INVALID;
        }

        $db = DB::connection();
        $lock = 'toyota:rankings:'.substr(hash('sha256', $db->getDatabaseName()), 0, 40);
        $locked = false;
        try {
            $locked = $db->getDriverName() === 'mysql'
                && (int) $db->selectOne('SELECT GET_LOCK(?, 0) AS acquired', [$lock], false)->acquired === 1;
            if (! $locked) {
                $this->error('Không lấy được khóa đối soát MySQL.');

                return self::FAILURE;
            }
            if (! in_array($db->selectOne('SELECT @@transaction_isolation AS isolation_level', [], false)->isolation_level,
                ['REPEATABLE-READ', 'SERIALIZABLE'], true)) {
                $this->error('Cần REPEATABLE-READ hoặc SERIALIZABLE để đối soát.');

                return self::FAILURE;
            }
            if ($db->transactionLevel() === 0) {
                $db->statement('SET TRANSACTION READ ONLY');
            }
            $report = $db->transaction(fn () => $reconciliation->report($month));
            $this->info($apply ? 'APPLY' : 'DRY-RUN');
            $this->line(json_encode($report, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            if ($this->option('export')) {
                $dir = storage_path('app/private/rankings/'.Str::uuid());
                File::ensureDirectoryExists($dir, 0700);
                foreach (['rankings' => $report, 'published-conflicts' => $report['published_conflicts']] as $name => $data) {
                    File::replace("$dir/$name.json", json_encode($data, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), 0600);
                }
                $this->info($dir);
            }
            if ($report['published_conflicts']) {
                $this->warn('Xung đột snapshot đã khóa. Cần đối soát C07 riêng, không công bố lại.');
            }
            // Rankings are live SQL projections. No materialized score rows to rewrite.
            if ($apply) {
                foreach (array_keys($report['periods']) as $key) {
                    Cache::forget('leaderboard:month:'.$key);
                }
                $this->info('Đã làm mới các kỳ tính trực tiếp. Không thay đổi hồ sơ, chế tài hay snapshot.');
            }

            return self::SUCCESS;
        } catch (Throwable $error) {
            $this->error('Đối soát chưa hoàn tất ('.$error::class.'). Kiểm tra tính toàn vẹn dữ liệu, cache và thư mục xuất.');

            return self::FAILURE;
        } finally {
            if ($locked) {
                $db->selectOne('SELECT RELEASE_LOCK(?)', [$lock], false);
            }
        }
    }
}
