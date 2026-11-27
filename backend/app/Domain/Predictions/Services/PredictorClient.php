<?php

namespace App\Domain\Predictions\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * HTTP client for the Python FastAPI malnutrition predictor service.
 */
class PredictorClient
{
    private string $baseUrl;
    private string $apiKey;
    private int    $timeout;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('services.predictor.url'), '/');
        $this->apiKey  = config('services.predictor.key');
        $this->timeout = config('services.predictor.timeout', 120);
    }

    // ------------------------------------------------------------------ health

    /**
     * @return array{status: string, model_loaded: bool, model_version: ?string}
     */
    public function health(): array
    {
        return $this->get('/health');
    }

    public function isHealthy(): bool
    {
        try {
            $h = $this->health();
            return ($h['status'] ?? '') === 'ok' && ($h['model_loaded'] ?? false);
        } catch (\Throwable) {
            return false;
        }
    }

    // ------------------------------------------------------------------ model info

    /**
     * Returns the model's training metrics (accuracy, per-class stats, confusion matrix, etc.).
     */
    public function modelInfo(): array
    {
        return $this->get('/model/info');
    }

    // ------------------------------------------------------------------ prediction

    /**
     * Send a batch of children with their measurement histories to the predictor.
     *
     * @param  array  $children  Each element: ['child_id' => int, 'measurements' => [...]]
     * @return array{predictions: array, skipped: array}
     *
     * @throws ConnectionException|RequestException
     */
    public function predictBatch(array $children): array
    {
        return $this->post('/predict/batch', ['children' => $children]);
    }

    /**
     * Format a Child Eloquent model (with loaded measurements) into the shape the Python API expects.
     *
     * @param  \App\Domain\Children\Models\Child  $child  Must have ->measurements eager-loaded.
     * @return array|null  Null if the child has no measurements.
     */
    public static function formatChild(\App\Domain\Children\Models\Child $child): ?array
    {
        if ($child->measurements->isEmpty()) {
            return null;
        }

        $measurements = $child->measurements
            ->sortBy('date_measured')
            ->map(fn ($m) => [
                'measurement_id' => $m->id,
                'date_measured'  => $m->date_measured->toDateString(),
                'weight'         => (float) $m->weight,
                'height'         => (float) $m->height,
                'age_days'       => (int) $m->age_days,
                'wfa_status'     => $m->wfa_status ?? 'N',
            ])
            ->values()
            ->all();

        return [
            'child_id'     => $child->id,
            'measurements' => $measurements,
        ];
    }

    // ------------------------------------------------------------------ transport

    private function get(string $path): array
    {
        $response = Http::withHeaders(['x-api-key' => $this->apiKey])
            ->timeout($this->timeout)
            ->get($this->baseUrl . $path);

        $response->throw();

        return $response->json();
    }

    private function post(string $path, array $body): array
    {
        Log::debug("PredictorClient POST {$path}", ['children_count' => count($body['children'] ?? [])]);

        $response = Http::withHeaders(['x-api-key' => $this->apiKey])
            ->timeout($this->timeout)
            ->post($this->baseUrl . $path, $body);

        $response->throw();

        return $response->json();
    }
}
