<?php

namespace App\Jobs\Domain\Predictions\Jobs;

use App\Domain\Children\Models\Child;
use App\Domain\Predictions\Models\ChildPrediction;
use App\Domain\Predictions\Services\PredictorClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Sends a batch of children (by ID) to the Python predictor service and
 * upserts the results into the child_predictions table.
 */
class PredictChildrenJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public int $backoff = 30;
    public int $timeout = 300;

    /**
     * @param  array<int>  $childIds  Child IDs to predict.
     */
    public function __construct(
        public array $childIds,
    ) {}

    public function handle(PredictorClient $client): void
    {
        // 1. Load children with ALL their measurements (the model needs the full history)
        $children = Child::with(['measurements' => fn ($q) => $q->orderBy('date_measured')])
            ->whereIn('id', $this->childIds)
            ->get();

        if ($children->isEmpty()) {
            return;
        }

        // 2. Format for the Python API
        $payload = $children
            ->map(fn (Child $c) => PredictorClient::formatChild($c))
            ->filter()
            ->values()
            ->all();

        if (empty($payload)) {
            Log::info('PredictChildrenJob: no children with measurements', ['ids' => $this->childIds]);
            return;
        }

        // 3. Call the Python service
        $result = $client->predictBatch($payload);

        // 4. Build a child_id -> barangay_id lookup
        $barangayMap = $children->pluck('barangay_id', 'id');

        // 5. Upsert predictions
        $rows = collect($result['predictions'] ?? [])->map(function (array $p) use ($barangayMap) {
            return [
                'child_id'                => $p['child_id'],
                'barangay_id'             => $barangayMap[$p['child_id']] ?? 0,
                'based_on_measurement_id' => $p['based_on_measurement_id'],
                'last_measured'           => $p['last_measured'],
                'predicted_status'        => $p['predicted_status'],
                'confidence'              => $p['confidence'],
                'p_underweight'           => $p['p_underweight'],
                'risk_level'              => $p['risk_level'],
                'probabilities'           => json_encode($p['probabilities']),
                'history_length'          => $p['history_length'],
                'model_version'           => $p['model_version'],
                'predicted_at'            => now(),
                'updated_at'              => now(),
                'created_at'              => now(),
            ];
        })->all();

        if (!empty($rows)) {
            // Upsert: insert or replace existing prediction for each child
            ChildPrediction::upsert(
                $rows,
                uniqueBy: ['child_id'],
                update: [
                    'barangay_id', 'based_on_measurement_id', 'last_measured',
                    'predicted_status', 'confidence', 'p_underweight', 'risk_level',
                    'probabilities', 'history_length', 'model_version', 'predicted_at', 'updated_at',
                ],
            );
        }

        $skippedCount = count($result['skipped'] ?? []);
        Log::info('PredictChildrenJob complete', [
            'predicted' => count($rows),
            'skipped'   => $skippedCount,
        ]);
    }
}
