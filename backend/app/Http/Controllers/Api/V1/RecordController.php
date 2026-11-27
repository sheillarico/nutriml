<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Children\Exports\RecordsCsvExporter;
use App\Domain\Children\Models\Measurement;
use App\Domain\Children\Queries\RecordQuery;
use App\Domain\Children\Services\RecordEditor;
use App\Domain\Imports\Exceptions\RowRejected;
use App\Domain\Predictions\Jobs\RefreshForecastJob;
use App\Http\Controllers\Controller;
use App\Http\Requests\BulkDeleteRecordsRequest;
use App\Http\Requests\BulkUpdateRecordsRequest;
use App\Http\Requests\RecordIndexRequest;
use App\Http\Requests\UpdateRecordRequest;
use App\Http\Resources\RecordResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RecordController extends Controller
{
    public function index(RecordIndexRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();
        $paginator = RecordQuery::ordered($filters)
            ->paginate((int) ($filters['per_page'] ?? 25))
            ->withQueryString();

        return RecordResource::collection($paginator);
    }

    public function export(RecordIndexRequest $request, AuditLogger $audit): StreamedResponse
    {
        $filters = $request->validated();
        $audit->log('exported', null, ['filters' => $filters]);

        return response()->streamDownload(function () use ($filters) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // byte-order mark so Excel reads UTF-8 correctly
            fputcsv($out, RecordsCsvExporter::HEADERS, ',', '"', '');

            RecordQuery::filtered($filters)
                ->with(['child.guardian', 'barangay'])
                ->chunkById(1000, function ($measurements) use ($out) {
                    foreach ($measurements as $m) {
                        fputcsv($out, RecordsCsvExporter::row($m), ',', '"', '');
                    }
                });

            fclose($out);
        }, 'nutriml_records_' . now()->format('Ymd_His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function update(UpdateRecordRequest $request, Measurement $measurement, RecordEditor $editor, AuditLogger $audit): JsonResponse
    {
        try {
            $updated = $editor->update($measurement, $request->validated());
        } catch (RowRejected $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $audit->log('record_updated', $updated, ['child_id' => $updated->child_id]);
        RefreshForecastJob::dispatch()->delay(now()->addSeconds(10));

        return response()->json(['data' => (new RecordResource($updated))->resolve()]);
    }

    public function bulkUpdate(BulkUpdateRecordsRequest $request, RecordEditor $editor, AuditLogger $audit): JsonResponse
    {
        $data = $request->validated();
        $changes = Arr::except($data, ['ids']);

        try {
            $count = $editor->bulkUpdate($data['ids'], $changes);
        } catch (RowRejected $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $audit->log('records_bulk_updated', null, [
            'count'  => $count,
            'fields' => array_keys(array_filter($changes, fn ($v) => $v !== null && $v !== '')),
        ]);
        RefreshForecastJob::dispatch()->delay(now()->addSeconds(10));

        return response()->json(['updated' => $count]);
    }

    public function bulkDelete(BulkDeleteRecordsRequest $request, RecordEditor $editor, AuditLogger $audit): JsonResponse
    {
        $data = $request->validated();
        $result = $editor->deleteRecords($data['ids'], $data['scope']);

        $audit->log('records_deleted', null, [
            'scope'    => $data['scope'],
            'selected' => count($data['ids']),
            'records'  => $result['records'],
            'children' => $result['children'],
        ]);
        RefreshForecastJob::dispatch()->delay(now()->addSeconds(10));

        return response()->json($result);
    }
}
