<?php

namespace App\Domain\Predictions\Jobs;

use App\Domain\Children\Models\Measurement;
use App\Domain\Predictions\Models\BarangayForecast;
use App\Domain\Predictions\Models\MunicipalityForecast;
use App\Domain\Predictions\Services\ForecastService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Brings the saved forecast back in line with the data after records were edited or deleted.
 * Only one waiting copy exists at a time, so many quick edits cause one refresh.
 */
class RefreshForecastJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $uniqueFor = 120;
    public int $tries = 1;

    public function handle(ForecastService $service): void
    {
        if (Measurement::query()->doesntExist()) {
            BarangayForecast::query()->delete();
            MunicipalityForecast::query()->delete();

            return;
        }

        try {
            $service->run();
        } catch (Throwable $e) {
            Log::warning('Forecast refresh failed: ' . $e->getMessage());
        }
    }
}
