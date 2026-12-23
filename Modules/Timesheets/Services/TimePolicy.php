<?php

namespace Modules\Timesheets\Services;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

final class TimePolicy
{
    public const DAILY_LIMIT = 720;

    public static function timerMinutes(int $seconds): int
    {
        if ($seconds <= 0) {
            throw new InvalidArgumentException('Bộ đếm phải chạy ít nhất một giây.');
        }

        return intdiv($seconds + 899, 900) * 15;
    }

    public static function week(string $day): array
    {
        $monday = CarbonImmutable::parse($day)->startOfWeek(CarbonImmutable::MONDAY);
        $sunday = $monday->addDays(6);

        return [
            'starts_on' => $monday->toDateString(),
            'ends_on' => $sunday->toDateString(),
            'remind_submit' => $sunday->addDay()->toDateString(),
            'remind_approve' => $sunday->addDays(3)->toDateString(),
        ];
    }
}
