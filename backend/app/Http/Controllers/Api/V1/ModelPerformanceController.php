<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Predictions\Services\ModelMetricsService;
use App\Domain\Predictions\Services\PredictorClient;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ModelPerformanceController extends Controller
{
    /**
     * GET /api/v1/model/health
     */
    public function health(PredictorClient $client): JsonResponse
    {
        try {
            return response()->json($client->health());
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Predictor service unreachable: ' . $e->getMessage(),
            ], 503);
        }
    }

    /**
     * GET /api/v1/model/metrics
     */
    public function metrics(ModelMetricsService $service): JsonResponse
    {
        $metrics = $service->get();

        if ($metrics === null) {
            return response()->json(['message' => 'Model metrics unavailable.'], 503);
        }

        return response()->json(['data' => $metrics]);
    }
}
