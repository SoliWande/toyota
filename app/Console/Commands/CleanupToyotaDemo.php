<?php

namespace App\Console\Commands;

use App\Services\DemoAccountAudit;
use App\Services\DemoCleanup;
use App\Services\DemoCleanupBackup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use LogicException;

class CleanupToyotaDemo extends Command
{
    protected $signature = 'toyota:cleanup-demo
        {--dry-run : Read-only audit (also the default)}
        {--details : In dry-run, list verified and review-only record IDs without personal data}
        {--check-seeder-passwords : With --details, compare accounts with configured seeder passwords without printing credentials}
        {--backup : Create a full private dump and authenticated receipt; never delete}
        {--execute : Delete only verified manifest records in one transaction}
        {--plan= : Exact plan_hash from dry-run}
        {--receipt= : Authenticated backup receipt path}
        {--restore-verified= : Backup SHA256 explicitly acknowledged after isolated restore testing}
        {--confirm= : Exact cleanup:<database> confirmation}
        {--allow-production : Additional production-only execution acknowledgement}';

    protected $description = 'Audit or safely remove verified Toyota demo records; defaults to dry-run, never deletes Dealer or storage files';

    public function handle(DemoCleanup $cleanup, DemoCleanupBackup $backup): int
    {
        try {
            if (count(array_filter([$this->option('dry-run'), $this->option('backup'), $this->option('execute')])) > 1) {
                throw new LogicException('Choose only dry-run, backup or execute.');
            }
            if (($this->option('details') && ($this->option('backup') || $this->option('execute')))
                || ($this->option('check-seeder-passwords') && ! $this->option('details'))) {
                throw new LogicException('Use --details only in dry-run and include it when checking seeder passwords.');
            }
            if ($this->option('execute')) {
                $database = DB::connection()->getDatabaseName();
                if ($this->option('confirm') !== 'cleanup:'.$database || ! $this->option('plan')
                    || ! $this->option('receipt') || ! $this->option('restore-verified')) {
                    throw new LogicException('Execution requires exact database confirmation, plan, backup receipt and restore acknowledgement.');
                }
                if (app()->environment('production') && (! $this->option('allow-production') || ! app()->isDownForMaintenance())) {
                    throw new LogicException('Production execution requires separate approval, --allow-production and maintenance mode; stop queue/other writers first.');
                }
                $this->line(json_encode($cleanup->execute($this->option('plan'), $this->option('receipt'), $this->option('restore-verified')), JSON_PRETTY_PRINT));

                return self::SUCCESS;
            }
            $plan = $cleanup->audit();
            if ($this->option('backup')) {
                $this->line(json_encode($backup->create($plan), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

                return self::SUCCESS;
            }
            if ($this->option('details') && isset($plan['ids'])) {
                $plan['details'] = app(DemoAccountAudit::class)->details($plan, $this->option('check-seeder-passwords'));
            }
            unset($plan['ids']); // Only the explicitly selected, redacted detail fields may disclose IDs.
            $plan['mode'] = 'dry-run';
            $this->line(json_encode($plan, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return $plan['eligible'] ? self::SUCCESS : self::FAILURE;
        } catch (LogicException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        } catch (\Throwable $exception) {
            Log::error('Toyota demo cleanup aborted.', ['exception_type' => $exception::class]);
            $this->error('Cleanup aborted. No automatic repair or retry; inspect private operator logs and transaction outcome.');

            return self::FAILURE;
        }
    }
}
