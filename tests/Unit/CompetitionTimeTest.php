<?php

namespace Tests\Unit;

use App\Enums\LeaderboardPeriod;
use App\Services\CompetitionTime;
use App\Services\LeaderboardService;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CompetitionTimeTest extends TestCase
{
    public static function edges(): array
    {
        return [
            ['2026-12-31 16:59:59.999999Z', '2026-12-31 23:59:59.999999', '2026-11-30 17:00:00', '2026-12-31 17:00:00'],
            ['2026-12-31 17:00:00Z', '2027-01-01 00:00:00.000000', '2026-12-31 17:00:00', '2027-01-31 17:00:00'],
            ['2027-01-01 00:00:00+07:00', '2027-01-01 00:00:00.000000', '2026-12-31 17:00:00', '2027-01-31 17:00:00'],
            ['2028-02-29 16:59:59Z', '2028-02-29 23:59:59.000000', '2028-01-31 17:00:00', '2028-02-29 17:00:00'],
            ['2028-02-29 17:00:00.000001Z', '2028-03-01 00:00:00.000001', '2028-02-29 17:00:00', '2028-03-31 17:00:00'],
        ];
    }

    #[DataProvider('edges')]
    public function test_storage_edges_and_idempotent_display(string $value, string $local, string $from, string $until): void
    {
        $instant = CarbonImmutable::parse($value);
        $display = CompetitionTime::local($instant);
        $this->assertSame($local, CompetitionTime::local($display)->format('Y-m-d H:i:s.u'));
        $this->assertTrue(CompetitionTime::storage($display)->equalTo($instant));
        [$start, $end] = app(LeaderboardService::class)->bounds(LeaderboardPeriod::Month, $instant);
        $this->assertSame('UTC', $start->timezoneName);
        $this->assertSame($from, $start->toDateTimeString());
        $this->assertSame($until, $end->toDateTimeString());
        $this->assertTrue($start <= $instant && $instant < $end);
    }
}
