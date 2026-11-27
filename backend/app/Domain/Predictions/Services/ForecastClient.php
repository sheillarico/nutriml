<?php

namespace App\Domain\Predictions\Services;

use Illuminate\Support\Facades\Http;

/** Talks to the Python forecaster. Only yearly counts are sent, never child-level data. */
final class ForecastClient
{
    /**
     * @param  array<int, array<string, mixed>>  $rows  barangay, year, indicator, n, cases
     * @return array<string, mixed>
     */
    public function forecast(array $rows): array
    {
        return Http::withHeaders(['X-Api-Key' => (string) config('services.predictor.key')])
            ->acceptJson()
            ->timeout(60)
            ->retry(2, 500)
            ->post(rtrim((string) config('services.predictor.url'), '/') . '/forecast', ['rows' => $rows])
            ->throw()
            ->json();
    }
}
