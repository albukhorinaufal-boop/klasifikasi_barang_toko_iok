<?php

namespace App\Support;

use Carbon\CarbonInterface;

class DateInput
{
    public static function toIso(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $trimmed, $matches) === 1) {
            $day = (int) $matches[1];
            $month = (int) $matches[2];
            $year = (int) $matches[3];

            if (checkdate($month, $day, $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }

            return null;
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $trimmed, $matches) === 1) {
            $year = (int) $matches[1];
            $month = (int) $matches[2];
            $day = (int) $matches[3];

            if (checkdate($month, $day, $year)) {
                return $trimmed;
            }
        }

        return null;
    }

    public static function toDisplay(CarbonInterface|string|null $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if ($value instanceof CarbonInterface) {
            return $value->format('d/m/Y');
        }

        $trimmed = trim($value);

        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $trimmed) === 1) {
            return $trimmed;
        }

        $iso = self::toIso($trimmed);

        if ($iso === null) {
            return $trimmed;
        }

        [$year, $month, $day] = explode('-', $iso);

        return "{$day}/{$month}/{$year}";
    }
}
