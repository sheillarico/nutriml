<?php

namespace App\Domain\Analytics\Services;

use Illuminate\Support\Facades\DB;

/**
 * Yearly counts per barangay and indicator, straight from the measurements table.
 * This is both the dashboard's data source and the exact input the Python forecaster expects.
 *
 * Denominators: a child counts toward an indicator only if that status is known.
 *   underweight  weight-for-age       stunting  height-for-age
 *   wasting / overweight  weight-for-height
 *   any          all three statuses known, and underweight OR stunted OR wasted
 */
final class BarangayYearStats
{
    /**
     * @return array<int, array{barangay: string, year: int, indicator: string, n: int, cases: int}>
     */
    public function rows(): array
    {
        $complete = 'm.wfa_status IS NOT NULL AND m.hfa_status IS NOT NULL AND m.wfh_status IS NOT NULL';

        $result = DB::table('measurements as m')
            ->join('barangays as b', 'b.id', '=', 'm.barangay_id')
            ->selectRaw("
                b.name AS barangay,
                m.measured_year AS yr,
                COUNT(m.wfa_status) AS uw_n,
                COALESCE(SUM(m.is_underweight), 0) AS uw_k,
                COUNT(m.hfa_status) AS st_n,
                COALESCE(SUM(m.is_stunted), 0) AS st_k,
                COUNT(m.wfh_status) AS wa_n,
                COALESCE(SUM(m.is_wasted), 0) AS wa_k,
                COALESCE(SUM(m.is_overweight), 0) AS ov_k,
                COALESCE(SUM(CASE WHEN {$complete} THEN 1 ELSE 0 END), 0) AS any_n,
                COALESCE(SUM(CASE WHEN {$complete}
                    AND (m.is_underweight = 1 OR m.is_stunted = 1 OR m.is_wasted = 1)
                    THEN 1 ELSE 0 END), 0) AS any_k
            ")
            ->groupBy('b.name', 'm.measured_year')
            ->orderBy('b.name')
            ->orderBy('m.measured_year')
            ->get();

        $rows = [];
        foreach ($result as $r) {
            $byIndicator = [
                'underweight' => [$r->uw_n, $r->uw_k],
                'stunting'    => [$r->st_n, $r->st_k],
                'wasting'     => [$r->wa_n, $r->wa_k],
                'overweight'  => [$r->wa_n, $r->ov_k],   // same denominator as wasting
                'any'         => [$r->any_n, $r->any_k],
            ];
            foreach ($byIndicator as $indicator => [$n, $cases]) {
                if ((int) $n > 0) {
                    $rows[] = [
                        'barangay'  => $r->barangay,
                        'year'      => (int) $r->yr,
                        'indicator' => $indicator,
                        'n'         => (int) $n,
                        'cases'     => (int) $cases,
                    ];
                }
            }
        }

        return $rows;
    }

    /**
     * Whole-municipality totals per year and indicator.
     *
     * @param  array<int, array<string, mixed>>|null  $rows
     * @return array<int, array<string, array{n: int, cases: int}>>
     */
    public function municipalityByYear(?array $rows = null): array
    {
        $out = [];
        foreach ($rows ?? $this->rows() as $r) {
            $y = $r['year'];
            $i = $r['indicator'];
            $out[$y][$i]['n'] = ($out[$y][$i]['n'] ?? 0) + $r['n'];
            $out[$y][$i]['cases'] = ($out[$y][$i]['cases'] ?? 0) + $r['cases'];
        }
        ksort($out);

        return $out;
    }
}
