<?php

namespace App\Domain\Imports\Jobs;

use App\Domain\Imports\Models\ImportBatch;
use App\Domain\Imports\Services\CsvImportService;
use App\Domain\Predictions\Services\ForecastService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Runs an import in the background, then refreshes the forecast (if the Python service is up). */
class ProcessCsvImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600;
    public int $tries = 1;

    public function __construct(public int $batchId)
    {
    }

    public function handle(CsvImportService $service, ForecastService $forecast): void
    {
        $batch = $service->run(ImportBatch::query()->findOrFail($this->batchId));

        if ($batch->status === 'completed' && $batch->success_rows > 0) {
            try {
                $forecast->run();
            } catch (Throwable $e) {
                // The import itself succeeded; the forecast can be refreshed later from the dashboard.
                Log::warning('Forecast refresh after import failed: ' . $e->getMessage());
            }
        }
    }

    public function failed(Throwable $e): void
    {
        ImportBatch::query()->whereKey($this->batchId)->update(['status' => 'failed', 'finished_at' => now()]);
    }
}
