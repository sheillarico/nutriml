<?php

namespace App\Domain\Imports\Support;

/**
 * Turns the status text in the CSV into fixed codes, and derives the
 * indicator flags used by the dashboard.
 *
 *   wfa (weight-for-age):        N, MUW, SUW
 *   hfa (length/height-for-age): N, MSt, SSt, T
 *   wfh (weight-for-length/ht):  N, MW/MAM, SW/SAM, OW, Ob
 */
final class StatusNormalizer
{
    private const MAPS = [
        'wfa' => [
            'n' => 'N', 'normal' => 'N',
            'muw' => 'MUW', 'moderately underweight' => 'MUW',
            'suw' => 'SUW', 'severely underweight' => 'SUW',
        ],
        'hfa' => [
            'n' => 'N', 'normal' => 'N',
            'mst' => 'MSt', 'moderately stunted' => 'MSt',
            'sst' => 'SSt', 'severely stunted' => 'SSt',
            't' => 'T', 'tall' => 'T',
        ],
        'wfh' => [
            'n' => 'N', 'normal' => 'N',
            'mw/mam' => 'MW/MAM', 'mw' => 'MW/MAM', 'mam' => 'MW/MAM', 'moderately wasted' => 'MW/MAM',
            'sw/sam' => 'SW/SAM', 'sw' => 'SW/SAM', 'sam' => 'SW/SAM', 'severely wasted' => 'SW/SAM',
            'ow' => 'OW', 'overweight' => 'OW',
            'ob' => 'Ob', 'obese' => 'Ob', 'obesity' => 'Ob',
        ],
    ];

    /** Text the data collectors typed instead of a status. Treated as "no value". */
    private const MISSING_MARKERS = [
        '', 'nan', 'null', 'missing information', 'use the wl/h column', 'check data',
    ];

    public static function wfa(?string $raw): ?string
    {
        return self::lookup('wfa', $raw);
    }

    public static function hfa(?string $raw): ?string
    {
        return self::lookup('hfa', $raw);
    }

    public static function wfh(?string $raw): ?string
    {
        return self::lookup('wfh', $raw);
    }

    /** True when the cell has text that is neither a known status nor a known "missing" marker. */
    public static function isUnrecognized(string $indicator, ?string $raw): bool
    {
        $key = self::clean($raw);

        return ! in_array($key, self::MISSING_MARKERS, true)
            && self::lookup($indicator, $raw) === null;
    }

    public static function isUnderweight(?string $wfa): ?bool
    {
        return $wfa === null ? null : in_array($wfa, ['MUW', 'SUW'], true);
    }

    public static function isStunted(?string $hfa): ?bool
    {
        return $hfa === null ? null : in_array($hfa, ['MSt', 'SSt'], true);
    }

    public static function isWasted(?string $wfh): ?bool
    {
        return $wfh === null ? null : in_array($wfh, ['MW/MAM', 'SW/SAM'], true);
    }

    public static function isOverweight(?string $wfh): ?bool
    {
        return $wfh === null ? null : in_array($wfh, ['OW', 'Ob'], true);
    }

    private static function lookup(string $indicator, ?string $raw): ?string
    {
        return self::MAPS[$indicator][self::clean($raw)] ?? null;
    }

    private static function clean(?string $raw): string
    {
        return strtolower(trim(preg_replace('/\s+/', ' ', (string) $raw)));
    }
}
