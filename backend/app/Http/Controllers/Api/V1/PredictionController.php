<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Children\Models\Barangay;
use App\Domain\Predictions\Models\ChildPrediction;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PredictionController extends Controller
{
    /**
     * GET /api/v1/predictions/barangays
     *
     * Returns one summary row per barangay: total children predicted,
     * counts by predicted status (SUW/MUW/N), underweight rate, risk breakdown.
     */
    public function byBarangay(Request $request): JsonResponse
    {
        $rows = ChildPrediction::query()
            ->join('barangays', 'barangays.id', '=', 'child_predictions.barangay_id')
            ->select(
                'child_predictions.barangay_id',
                'barangays.name as barangay_name',
                DB::raw('COUNT(*) as total_children'),
                DB::raw("SUM(CASE WHEN predicted_status = 'SUW' THEN 1 ELSE 0 END) as suw_count"),
                DB::raw("SUM(CASE WHEN predicted_status = 'MUW' THEN 1 ELSE 0 END) as muw_count"),
                DB::raw("SUM(CASE WHEN predicted_status = 'N'   THEN 1 ELSE 0 END) as normal_count"),
                DB::raw("SUM(CASE WHEN predicted_status IN ('SUW','MUW') THEN 1 ELSE 0 END) as underweight_count"),
                DB::raw("ROUND(AVG(p_underweight), 4) as avg_p_underweight"),
                DB::raw("SUM(CASE WHEN risk_level = 'high'   THEN 1 ELSE 0 END) as high_risk_count"),
                DB::raw("SUM(CASE WHEN risk_level = 'medium' THEN 1 ELSE 0 END) as medium_risk_count"),
                DB::raw("SUM(CASE WHEN risk_level = 'low'    THEN 1 ELSE 0 END) as low_risk_count"),
                DB::raw('MAX(child_predictions.predicted_at) as latest_prediction_at'),
                DB::raw("MAX(child_predictions.model_version) as model_version"),
            )
            ->groupBy('child_predictions.barangay_id', 'barangays.name')
            ->orderBy('barangays.name')
            ->get()
            ->map(fn ($row) => [
                'barangay_id'          => $row->barangay_id,
                'barangay_name'        => $row->barangay_name,
                'total_children'       => (int) $row->total_children,
                'predicted_status' => [
                    'SUW'    => (int) $row->suw_count,
                    'MUW'    => (int) $row->muw_count,
                    'N'      => (int) $row->normal_count,
                ],
                'underweight_count'    => (int) $row->underweight_count,
                'underweight_rate'     => $row->total_children > 0
                    ? round($row->underweight_count / $row->total_children, 4)
                    : 0,
                'avg_p_underweight'    => (float) $row->avg_p_underweight,
                'risk_breakdown' => [
                    'high'   => (int) $row->high_risk_count,
                    'medium' => (int) $row->medium_risk_count,
                    'low'    => (int) $row->low_risk_count,
                ],
                'latest_prediction_at' => $row->latest_prediction_at,
                'model_version'        => $row->model_version,
            ]);

        return response()->json([
            'data'  => $rows,
            'count' => $rows->count(),
        ]);
    }

    /**
     * GET /api/v1/predictions/municipality
     *
     * Returns the municipality-wide totals across all barangays.
     */
    public function municipality(Request $request): JsonResponse
    {
        $row = ChildPrediction::query()
            ->select(
                DB::raw('COUNT(*) as total_children'),
                DB::raw("SUM(CASE WHEN predicted_status = 'SUW' THEN 1 ELSE 0 END) as suw_count"),
                DB::raw("SUM(CASE WHEN predicted_status = 'MUW' THEN 1 ELSE 0 END) as muw_count"),
                DB::raw("SUM(CASE WHEN predicted_status = 'N'   THEN 1 ELSE 0 END) as normal_count"),
                DB::raw("SUM(CASE WHEN predicted_status IN ('SUW','MUW') THEN 1 ELSE 0 END) as underweight_count"),
                DB::raw("ROUND(AVG(p_underweight), 4) as avg_p_underweight"),
                DB::raw("SUM(CASE WHEN risk_level = 'high'   THEN 1 ELSE 0 END) as high_risk_count"),
                DB::raw("SUM(CASE WHEN risk_level = 'medium' THEN 1 ELSE 0 END) as medium_risk_count"),
                DB::raw("SUM(CASE WHEN risk_level = 'low'    THEN 1 ELSE 0 END) as low_risk_count"),
                DB::raw('MAX(predicted_at) as latest_prediction_at'),
                DB::raw("MAX(model_version) as model_version"),
            )
            ->first();

        $total = (int) $row->total_children;

        return response()->json([
            'data' => [
                'total_children'    => $total,
                'predicted_status'  => [
                    'SUW' => (int) $row->suw_count,
                    'MUW' => (int) $row->muw_count,
                    'N'   => (int) $row->normal_count,
                ],
                'underweight_count' => (int) $row->underweight_count,
                'underweight_rate'  => $total > 0
                    ? round($row->underweight_count / $total, 4)
                    : 0,
                'avg_p_underweight' => (float) $row->avg_p_underweight,
                'risk_breakdown'    => [
                    'high'   => (int) $row->high_risk_count,
                    'medium' => (int) $row->medium_risk_count,
                    'low'    => (int) $row->low_risk_count,
                ],
                'total_barangays'       => ChildPrediction::distinct('barangay_id')->count(),
                'latest_prediction_at'  => $row->latest_prediction_at,
                'model_version'         => $row->model_version,
            ],
        ]);
    }

    /**
     * GET /api/v1/predictions/barangays/{barangayId}/children
     *
     * Returns every child prediction within a specific barangay.
     */
    public function childrenInBarangay(Request $request, int $barangayId): JsonResponse
    {
        $barangay = Barangay::findOrFail($barangayId);

        $predictions = ChildPrediction::with('child:id,full_name,sex,date_of_birth')
            ->where('barangay_id', $barangayId)
            ->orderByRaw("FIELD(risk_level, 'high', 'medium', 'low')")
            ->orderByDesc('p_underweight')
            ->get()
            ->map(fn ($p) => [
                'child_id'         => $p->child_id,
                'child_name'       => $p->child?->full_name,
                'sex'              => $p->child?->sex,
                'date_of_birth'    => $p->child?->date_of_birth?->toDateString(),
                'last_measured'    => $p->last_measured?->toDateString(),
                'predicted_status' => $p->predicted_status,
                'confidence'       => $p->confidence,
                'p_underweight'    => $p->p_underweight,
                'risk_level'       => $p->risk_level,
                'probabilities'    => $p->probabilities,
                'history_length'   => $p->history_length,
                'model_version'    => $p->model_version,
                'predicted_at'     => $p->predicted_at?->toISOString(),
            ]);

        return response()->json([
            'barangay'  => ['id' => $barangay->id, 'name' => $barangay->name],
            'data'      => $predictions,
            'count'     => $predictions->count(),
        ]);
    }
}
