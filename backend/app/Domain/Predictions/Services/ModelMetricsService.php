<?php

namespace App\Domain\Predictions\Services;

use Illuminate\Support\Facades\Cache;

/**
 * Fetches and caches model training metrics from the Python predictor service.
 */
class ModelMetricsService
{
    public function __construct(private PredictorClient $client) {}

    /**
     * Get model training/validation metrics (cached for 1 hour).
     */
    public function get(): ?array
    {
        return Cache::remember('predictor:model_info', 3600, function () {
            try {
                return $this->client->modelInfo();
            } catch (\Throwable $e) {
                report($e);
                return null;
            }
        });
    }

    /**
     * Force-refresh the cached metrics.
     */
    public function refresh(): ?array
    {
        Cache::forget('predictor:model_info');
        return $this->get();
    }
}
