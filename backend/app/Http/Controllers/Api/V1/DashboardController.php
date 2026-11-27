<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Analytics\Services\BarangayYearStats;
use App\Domain\Children\Models\Barangay;
use App\Domain\Children\Models\Child;
use App\Domain\Children\Models\Measurement;
use App\Domain\Predictions\Models\BarangayForecast;
use App\Domain\Predictions\Models\MunicipalityForecast;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    private const INDICATORS = ['underweight', 'stunting', 'wasting', 'overweight', 'any'];

    /** Municipality totals per year, plus the saved forecast for next year. */
    public function summary(BarangayYearStats $stats): JsonResponse
    {
        $byYear = $stats->municipalityByYear();
        $measured = Measurement::query()
            ->selectRaw('measured_year, COUNT(*) AS c')
            ->groupBy('measured_year')
            ->pluck('c', 'measured_year');

        $years = [];
        foreach ($byYear as $year => $indicators) {
            $rates = [];
            foreach ($indicators as $indicator => $v) {
                $rates[$indicator] = [
                    'rate' => $v['n'] > 0 ? round($v['cases'] / $v['n'], 4) : null,
                    'n'    => $v['n'],
                ];
            }
            $years[] = ['year' => $year, 'measurements' => (int) ($measured[$year] ?? 0), 'rates' => $rates];
        }

        $targetYear = MunicipalityForecast::query()->max('target_year');
        $forecast = ['target_year' => null, 'indicators' => null, 'updated_at' => null];
        if ($targetYear) {
            $rows = MunicipalityForecast::query()->where('target_year', $targetYear)->get();
            $forecast = [
                'target_year' => (int) $targetYear,
                'updated_at'  => $rows->max('updated_at')?->toIso8601String(),
                'indicators'  => $rows->keyBy('indicator')->map(fn ($f) => [
                    'rate'             => $f->predicted_rate,
                    'lower'            => $f->lower,
                    'upper'            => $f->upper,
                    'last_year_rate'   => $f->last_year_rate,
                    'last_year_change' => $f->last_year_change,
                    'method'           => $f->method,
                ]),
            ];
        }

        return response()->json([
            'totals'   => [
                'measurements' => Measurement::count(),
                'children'     => Child::count(),
                'barangays'    => Barangay::count(),
            ],
            'years'    => $years,
            'forecast' => $forecast,
        ]);
    }

    /** One indicator for every barangay and year, with next year's forecast. */
    public function barangays(Request $request, BarangayYearStats $stats): JsonResponse
    {
        $indicator = $request->validate([
            'indicator' => ['nullable', Rule::in(self::INDICATORS)],
        ])['indicator'] ?? 'any';

        $rows = array_values(array_filter($stats->rows(), fn ($r) => $r['indicator'] === $indicator));

        $series = [];
        $municipality = [];
        foreach ($rows as $r) {
            $series[$r['barangay']][] = ['year' => $r['year'], 'n' => $r['n'], 'rate' => round($r['cases'] / $r['n'], 4)];
            $municipality[$r['year']]['n'] = ($municipality[$r['year']]['n'] ?? 0) + $r['n'];
            $municipality[$r['year']]['cases'] = ($municipality[$r['year']]['cases'] ?? 0) + $r['cases'];
        }
        ksort($municipality);

        $targetYear = BarangayForecast::query()->where('indicator', $indicator)->max('target_year');
        $forecasts = collect();
        $municipalityForecast = null;
        if ($targetYear) {
            $forecasts = BarangayForecast::query()
                ->where('indicator', $indicator)->where('target_year', $targetYear)
                ->get()->keyBy('barangay_id');
            $m = MunicipalityForecast::query()
                ->where('indicator', $indicator)->where('target_year', $targetYear)->first();
            $municipalityForecast = $m ? [
                'rate' => $m->predicted_rate, 'lower' => $m->lower, 'upper' => $m->upper,
                'last_year_change' => $m->last_year_change, 'method' => $m->method,
            ] : null;
        }

        $barangays = Barangay::query()->orderBy('name')->get()->map(function ($b) use ($series, $forecasts) {
            $f = $forecasts->get($b->id);

            return [
                'id'       => $b->id,
                'name'     => $b->name,
                'series'   => $series[$b->name] ?? [],
                'forecast' => $f ? [
                    'rate' => $f->predicted_rate, 'lower' => $f->lower, 'upper' => $f->upper,
                    'last_year_rate' => $f->last_year_rate, 'low_data' => $f->low_data,
                ] : null,
            ];
        })->values();

        return response()->json([
            'indicator'    => $indicator,
            'years'        => array_values(array_unique(array_column($rows, 'year'))),
            'target_year'  => $targetYear ? (int) $targetYear : null,
            'municipality' => [
                'series'   => collect($municipality)->map(fn ($v, $year) => [
                    'year' => (int) $year, 'n' => $v['n'], 'rate' => round($v['cases'] / $v['n'], 4),
                ])->values(),
                'forecast' => $municipalityForecast,
            ],
            'barangays'    => $barangays,
        ]);
    }

    /** How reliable the forecast method has been on past years. */
    public function model(): JsonResponse
    {
        $targetYear = MunicipalityForecast::query()->max('target_year');
        $items = [];

        if ($targetYear) {
            foreach (MunicipalityForecast::query()->where('target_year', $targetYear)->get() as $f) {
                $backtest = $f->backtest ?? [];
                $mae = $backtest['mae_by_method'][$f->method] ?? null;
                $items[] = [
                    'indicator'      => $f->indicator,
                    'method'         => $f->method,
                    'typical_error'  => $mae,
                    'baseline_error' => $backtest['mae_by_method']['last'] ?? null,
                    'skill_vs_last'  => $backtest['skill_vs_last'] ?? null,
                    'years_tested'   => $backtest['years'] ?? [],
                    'model_version'  => $f->model_version,
                    'updated_at'     => $f->updated_at?->toIso8601String(),
                ];
            }
        }

        return response()->json(['target_year' => $targetYear ? (int) $targetYear : null, 'indicators' => $items]);
    }
}
