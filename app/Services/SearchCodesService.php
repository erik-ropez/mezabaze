<?php

namespace App\Services;

class SearchCodesService
{
    public function getAllCodes(): array
    {
        $daysInMonth = [31, 29, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        $codes = [];

        foreach ($daysInMonth as $monthIndex => $days) {
            $month = $monthIndex + 1;
            for ($day = 1; $day <= $days; $day++) {
                $codes[] = sprintf('%02d%02d', $day, $month);
            }
        }

        return $codes;
    }
}