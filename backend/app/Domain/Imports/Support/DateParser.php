<?php

namespace App\Domain\Imports\Support;

use Carbon\CarbonImmutable;
use DateTimeImmutable;

/**
 * Parses the date styles found in the CSV:
 *   "Jun-05-2021", "Jan-20-25" (two-digit year), "01-20-2025", "2025-01-20".
 * Anything else (e.g. place names typed into a date cell) returns null.
 */
final class DateParser
{
    private const FORMATS = [
        'M-d-Y', 'M-d-y', 'm-d-Y', 'm-d-y', 'Y-m-d', 'n/j/Y', 'n/j/y', 'M d, Y', 'd-M-Y',
    ];

    public static function parse(?string $raw): ?CarbonImmutable
    {
        $text = trim((string) $raw);
        if ($text === '') {
            return null;
        }

        foreach (self::FORMATS as $format) {
            $date = DateTimeImmutable::createFromFormat('!' . $format, $text);
            $errors = DateTimeImmutable::getLastErrors();

            if ($date === false) {
                continue;
            }
            if ($errors && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) {
                continue;   // e.g. "Feb-30-2025"
            }

            // "Y" accepts "21" as year 21, so a plausibility check sends two-digit
            // years on to the "y" formats instead.
            $year = (int) $date->format('Y');
            if ($year < 1990 || $year > 2100) {
                continue;
            }

            return CarbonImmutable::instance($date);
        }

        return null;
    }
}
