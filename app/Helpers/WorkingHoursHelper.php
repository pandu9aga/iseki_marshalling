<?php

namespace App\Helpers;

use Carbon\Carbon;

class WorkingHoursHelper
{
    /**
     * Hitung total detik kerja antara $start dan $end:
     * - Senin - Kamis: 07:30-10:00, 10:10-12:00, 12:40-15:00, 15:10-16:30
     * - Jumat:         07:30-10:00, 10:10-11:50, 13:00-15:00, 15:10-17:00
     * - Sabtu & Minggu: tidak dihitung
     */
    public static function workingSecondsBetween(Carbon $start, Carbon $end): int
    {
        if ($end->lte($start)) {
            return 0;
        }

        $totalSeconds = 0;
        $cursor = $start->copy()->startOfDay();
        $lastDay = $end->copy()->startOfDay();

        while ($cursor->lte($lastDay)) {
            $dayOfWeek = $cursor->dayOfWeekIso; // 1 = Senin .. 5 = Jumat, 6 = Sabtu, 7 = Minggu
            $slots = self::slotsForDay($dayOfWeek);

            foreach ($slots as [$fromTime, $toTime]) {
                $slotStart = $cursor->copy()->setTimeFromTimeString($fromTime);
                $slotEnd = $cursor->copy()->setTimeFromTimeString($toTime);

                $effectiveStart = $start->gt($slotStart) ? $start : $slotStart;
                $effectiveEnd = $end->lt($slotEnd) ? $end : $slotEnd;

                if ($effectiveEnd->gt($effectiveStart)) {
                    $totalSeconds += $effectiveStart->diffInSeconds($effectiveEnd);
                }
            }

            $cursor->addDay();
        }

        return $totalSeconds;
    }

    private static function slotsForDay(int $dayOfWeekIso): array
    {
        if ($dayOfWeekIso >= 1 && $dayOfWeekIso <= 4) {
            return [
                ['07:30:00', '10:00:00'],
                ['10:10:00', '12:00:00'],
                ['12:40:00', '15:00:00'],
                ['15:10:00', '16:30:00'],
            ];
        }

        if ($dayOfWeekIso === 5) {
            return [
                ['07:30:00', '10:00:00'],
                ['10:10:00', '11:50:00'],
                ['13:00:00', '15:00:00'],
                ['15:10:00', '17:00:00'],
            ];
        }

        return [];
    }
}
