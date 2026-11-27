<?php

namespace App\Domain\Children\Exports;

/** Stops spreadsheet programs from running text that starts with = + - @ as a formula. */
final class CsvCell
{
    public static function safe(mixed $value): string
    {
        $text = (string) ($value ?? '');

        return ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true))
            ? "'" . $text
            : $text;
    }
}
