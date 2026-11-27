<?php

namespace App\Domain\Predictions\Services;

use App\Domain\Analytics\Services\BarangayYearStats;
use App\Domain\Children\Models\Barangay;
use App\Domain\Predictions\Models\BarangayForecast;
use App\Domain\Predictions\Models\MunicipalityForecast;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Builds the yearly counts, asks the Python service for a forecast and saves the result. */
final class ForecastService
{
    public function __construct(
        private readonly BarangayYearStats $stats,
        private readonly ForecastClient $client,
    ) {
    }

    /** @return array<string, mixed> the raw forecast response */
    public function run(): array
    {
        $rows = $this->stats->rows();
        if ($rows === []) {
            throw new RuntimeException('No measurements to forecast from. Import a CSV first.');
        }

        $result = $this->client->forecast($rows);
        $barangayIds = Barangay::query()->pluck('id', 'name')->all();
        $version = (string) $result['model_version'];
        $year = (int) $result['target_year'];

        DB::transaction(function () use ($result, $barangayIds, $version, $year) {
            // If data was removed, an older forecast for a different year must not linger.
            BarangayForecast::query()->where('target_year', '!=', $year)->delete();
            MunicipalityForecast::query()->where('target_year', '!=', $year)->delete();

            foreach ($result['indicators'] as $indicator => $data) {
                $m = $data['municipality'];

                MunicipalityForecast::updateOrCreate(
                    ['indicator' => $indicator, 'target_year' => $year, 'model_version' => $version],
                    [
                        'predicted_rate'   => round($m['predicted_rate'], 4),
                        'lower'            => round($m['lower'], 4),
                        'upper'            => round($m['upper'], 4),
                        'last_year_rate'   => isset($m['last_year_rate']) ? round($m['last_year_rate'], 4) : null,
                        'last_year_change' => isset($m['last_year_change']) ? round($m['last_year_change'], 4) : null,
                        'n_last_year'      => (int) $m['n_last_year'],
                        'method'           => $data['method'],
                        'backtest'         => $data['backtest'],
                    ]
                );

                foreach ($data['barangays'] as $b) {
                    $barangayId = $barangayIds[$b['barangay']] ?? null;
                    if ($barangayId === null) {
                        continue;
                    }

                    BarangayForecast::updateOrCreate(
                        ['barangay_id' => $barangayId, 'indicator' => $indicator, 'target_year' => $year, 'model_version' => $version],
                        [
                            'predicted_rate' => round($b['predicted_rate'], 4),
                            'lower'          => round($b['lower'], 4),
                            'upper'          => round($b['upper'], 4),
                            'last_year_rate' => isset($b['last_year_rate']) ? round($b['last_year_rate'], 4) : null,
                            'n_last_year'    => (int) $b['n_last_year'],
                            'low_data'       => (bool) $b['low_data'],
                            'method'         => $data['method'],
                        ]
                    );
                }
            }
        });

        return $result;
    }
}
