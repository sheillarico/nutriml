<?php

namespace App\Domain\Imports\Support;

/** Cleans numeric cells such as "15.1", "6.,5" or "Missing information". */
final class NumberParser
{
    public static function decimal(?string $raw): ?float
    {
        $text = trim((string) $raw);
        if ($text === '') {
            return null;
        }

        $lower = strtolower($text);
        if (in_array($lower, ['nan', 'null', 'missing information', 'use the wl/h column', 'check data'], true)) {
            return null;
        }

        $text = str_replace(',', '.', $text);              // decimal comma -> point
        $text = preg_replace('/[^\d.\-]/', '', $text);     // drop stray characters
        $text = preg_replace('/\.{2,}/', '.', $text);      // "6..5" -> "6.5"

        return is_numeric($text) ? (float) $text : null;
    }

    public static function integer(?string $raw): ?int
    {
        $value = self::decimal($raw);

        return $value === null ? null : (int) round($value);
    }
}
