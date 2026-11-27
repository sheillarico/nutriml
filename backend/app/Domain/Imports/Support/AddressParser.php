<?php

namespace App\Domain\Imports\Support;

/**
 * Turns the CSV's free-text "ADDRESS OR LOCATION OF CHILD'S RESIDENCE" into
 * a canonical barangay (one of the 29 official names) plus an optional zone.
 *
 *   "Zone 4B, Calalahan"                  -> Calalahan, zone 4B
 *   "Zone 6A-Adiangao Sjcs."              -> Adiangao,  zone 6A
 *   "Zone 2, Sta. Cruz"                   -> Santa Cruz, zone 2
 *   "Bahay, San Jose,Camarines Sur"       -> Bahay      (San Jose = the municipality)
 *   "Zone"                                -> null barangay (importer should log an error row)
 */
final class AddressParser
{
    public const BARANGAYS = [
        'Adiangao', 'Bagacay', 'Bahay', 'Boclod', 'Calalahan', 'Calawit', 'Camagong',
        'Catalotoan', 'Danlog', 'Del Carmen', 'Dolo', 'Kinalansan', 'Mampirao', 'Manzana',
        'Minoro', 'Palale', 'Ponglon', 'Pugay', 'Sabang', 'Salogon', 'San Antonio',
        'San Juan', 'San Vicente', 'Santa Cruz', 'Soledad', 'Tagas', 'Tambangan',
        'Telegrafo', 'Tominawog',
    ];

    /** @return array{barangay: ?string, zone: ?string} */
    public static function parse(?string $raw): array
    {
        $text = self::normalize((string) $raw);

        return [
            'barangay' => self::matchBarangay($text),
            'zone'     => self::matchZone((string) $raw),
        ];
    }

    private static function matchBarangay(string $text): ?string
    {
        // Longest names first so "San Antonio" is never shadowed by a shorter match.
        $names = self::BARANGAYS;
        usort($names, fn ($a, $b) => strlen($b) <=> strlen($a));

        foreach ($names as $name) {
            if (preg_match('/\b' . preg_quote(self::normalize($name), '/') . '\b/', $text)) {
                return $name;
            }
        }

        return null;
    }

    private static function matchZone(string $raw): ?string
    {
        return preg_match('/zone\s*0*(\d+[A-Za-z]?)/i', $raw, $m) ? strtoupper($m[1]) : null;
    }

    private static function normalize(string $s): string
    {
        $s = strtolower($s);
        $s = preg_replace('/\bsta\.?\s/', 'santa ', $s);   // "Sta. Cruz" -> "santa cruz"
        $s = preg_replace('/[^a-z0-9 ]+/', ' ', $s);        // punctuation -> space
        return trim(preg_replace('/\s+/', ' ', $s));
    }
}
