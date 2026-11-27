<?php

namespace App\Domain\Imports\Support;

/**
 * Maps the CSV's header row to internal keys, ignoring case, spacing,
 * punctuation and a leading byte-order mark (common in Excel exports).
 */
final class HeaderMapper
{
    /** Keys a file must provide for rows to be usable. */
    public const REQUIRED = ['child_name', 'address', 'date_measured', 'weight', 'height'];

    private const ALIASES = [
        'child seq'                          => 'seq_no',
        'address or location of child s residence' => 'address',
        'address'                            => 'address',
        'name of mother or caregiver'        => 'guardian_name',
        'full name of child'                 => 'child_name',
        'belongs to ip group'                => 'is_ip_group',
        'sex'                                => 'sex',
        'date of birth'                      => 'date_of_birth',
        'date measured'                      => 'date_measured',
        'weight'                             => 'weight',
        'height'                             => 'height',
        'age in month'                       => 'age_months',
        'age in days'                        => 'age_days',
        'weight for age status'              => 'wfa_status',
        'length height for age status'       => 'hfa_status',
        'weight for length height status'    => 'wfh_status',
        'deworming'                          => 'deworming',
        'vitamins'                           => 'vitamins',
        'immunization'                       => 'immunization',
        'breastfeeding'                      => 'breastfeeding',
        'recent illness'                     => 'recent_illness',
        'feeding program'                    => 'feeding_program',
    ];

    /**
     * @param  array<int, string|null>  $headers
     * @return array<int, string>  column index => internal key (unknown columns are skipped)
     */
    public static function map(array $headers): array
    {
        $map = [];
        foreach ($headers as $index => $header) {
            $key = self::ALIASES[self::normalize((string) $header)] ?? null;
            if ($key !== null && ! in_array($key, $map, true)) {
                $map[$index] = $key;
            }
        }

        return $map;
    }

    /** @return array<int, string> required keys that the file does not contain */
    public static function missingRequired(array $map): array
    {
        return array_values(array_diff(self::REQUIRED, array_values($map)));
    }

    private static function normalize(string $header): string
    {
        $header = preg_replace('/^\xEF\xBB\xBF/', '', $header);   // strip BOM
        $header = strtolower($header);
        $header = preg_replace('/[^a-z0-9]+/', ' ', $header);

        return trim($header);
    }
}
