<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use DateTimeInterface;

final class CompetitionTime
{
    public const LABEL = 'Giờ Việt Nam (GMT+7)';

    public static function local(DateTimeInterface $instant): CarbonImmutable
    {
        return CarbonImmutable::instance($instant)->setTimezone(config('app.business_timezone'));
    }

    public static function storage(DateTimeInterface $instant): CarbonImmutable
    {
        return CarbonImmutable::instance($instant)->setTimezone(config('app.timezone'));
    }

    public static function month(string $key): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m', $key, config('app.business_timezone'));
    }

    public static function day(string $date): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $date, config('app.business_timezone'));
    }
}
