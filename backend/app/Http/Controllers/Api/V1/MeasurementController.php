<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Children\Services\MeasurementIngestService;
use App\Domain\Imports\Exceptions\RowRejected;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMeasurementRequest;
use Illuminate\Http\JsonResponse;

/** Manual entry. Uses the same ingest service as the CSV import, so the rules are identical. */
class MeasurementController extends Controller
{
    public function store(StoreMeasurementRequest $request, MeasurementIngestService $ingest, AuditLogger $audit): JsonResponse
    {
        $d = $request->validated();
        $zone = trim((string) ($d['zone'] ?? ''));

        $row = [
            'child_name'      => $d['child_name'],
            'address'         => ($zone !== '' ? "Zone {$zone}, " : '') . $d['barangay'],
            'guardian_name'   => $d['guardian_name'] ?? null,
            'is_ip_group'     => ! empty($d['is_ip_group']) ? 'YES' : 'NO',
            'sex'             => $d['sex'] ?? null,
            'date_of_birth'   => $d['date_of_birth'],
            'date_measured'   => $d['date_measured'],
            'weight'          => isset($d['weight']) ? (string) $d['weight'] : null,
            'height'          => isset($d['height']) ? (string) $d['height'] : null,
            'wfa_status'      => $d['wfa_status'] ?? null,
            'hfa_status'      => $d['hfa_status'] ?? null,
            'wfh_status'      => $d['wfh_status'] ?? null,
            'deworming'       => $d['deworming'] ?? null,
            'vitamins'        => $d['vitamins'] ?? null,
            'immunization'    => $d['immunization'] ?? null,
            'breastfeeding'   => $d['breastfeeding'] ?? null,
            'recent_illness'  => $d['recent_illness'] ?? null,
            'feeding_program' => $d['feeding_program'] ?? null,
        ];

        try {
            $created = $ingest->ingest($row);
        } catch (RowRejected $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        if (! $created) {
            return response()->json(['message' => 'This child already has a record for that date.'], 409);
        }

        $audit->log('manual_entry', null, ['child' => $d['child_name'], 'date' => $d['date_measured']]);

        return response()->json(['message' => 'Record saved.'], 201);
    }
}
