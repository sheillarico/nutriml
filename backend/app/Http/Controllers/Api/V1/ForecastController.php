<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Predictions\Services\ForecastService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Throwable;

class ForecastController extends Controller
{
    public function run(ForecastService $service): JsonResponse
    {
        try {
            $result = $service->run();
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'message' => 'The prediction service could not be reached. Make sure the Python service is running.',
            ], 502);
        }

        return response()->json(['target_year' => $result['target_year'], 'warnings' => $result['warnings']]);
    }
}
