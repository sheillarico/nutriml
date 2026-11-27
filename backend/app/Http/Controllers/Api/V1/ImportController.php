<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Children\Exports\CsvCell;
use App\Domain\Imports\Jobs\ProcessCsvImportJob;
use App\Domain\Imports\Models\ImportBatch;
use App\Domain\Imports\Services\ImportDeleter;
use App\Domain\Predictions\Jobs\RefreshForecastJob;
use App\Http\Controllers\Controller;
use App\Http\Requests\UploadImportRequest;
use App\Http\Resources\ImportBatchResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Throwable;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportController extends Controller
{
    public function index(): JsonResponse
    {
        $batches = ImportBatch::query()->with('user')->latest('id')->limit(50)->get();

        return response()->json(['data' => ImportBatchResource::collection($batches)->resolve()]);
    }

    /** Files up to this size (roughly 2,000 rows) are imported right away instead of waiting for the queue worker. */
    private const INSTANT_IMPORT_BYTES = 400_000;

    public function store(UploadImportRequest $request, AuditLogger $audit): JsonResponse
    {
        $file = $request->file('file');
        $size = $file->getSize();
        $path = $file->store('imports');   // private storage, not reachable from the web

        $batch = ImportBatch::create([
            'user_id'     => $request->user()->id,
            'source'      => 'csv',
            'filename'    => $file->getClientOriginalName(),
            'stored_path' => Storage::path($path),
            'status'      => 'pending',
        ]);
        $audit->log('import_uploaded', $batch, ['filename' => $batch->filename]);

        if ($size <= self::INSTANT_IMPORT_BYTES) {
            // Small file: import it now. Nothing else has to be running, and the result is ready when the page opens.
            set_time_limit(180);
            try {
                ProcessCsvImportJob::dispatchSync($batch->id);
            } catch (Throwable $e) {
                report($e);
                $batch->update(['status' => 'failed', 'finished_at' => now()]);
            }
        } else {
            // Large file: import it in the background (needs "php artisan queue:work").
            ProcessCsvImportJob::dispatch($batch->id);
        }

        return response()->json(['data' => (new ImportBatchResource($batch->refresh()->load('user')))->resolve()], 202);
    }

    public function show(ImportBatch $batch): JsonResponse
    {
        $errors = $batch->errors()->orderBy('row_number')->limit(100)->get()->map(fn ($e) => [
            'row_number'    => $e->row_number,
            'message'       => $e->message,
            'child_name'    => $e->raw_data['child_name'] ?? null,
            'address'       => $e->raw_data['address'] ?? null,
            'date_measured' => $e->raw_data['date_measured'] ?? null,
        ]);

        return response()->json([
            'data'         => (new ImportBatchResource($batch->load('user')))->resolve(),
            'errors'       => $errors,
            'errors_total' => $batch->errors()->count(),
        ]);
    }

    /** Deletes the import, every record it added, and children left without records. */
    public function destroy(ImportBatch $batch, ImportDeleter $deleter, AuditLogger $audit): JsonResponse
    {
        // A running import can't be deleted. One that has been "processing" for over an hour is treated as stuck.
        if ($batch->status === 'processing' && $batch->started_at?->gt(now()->subHour())) {
            return response()->json(['message' => 'This import is still running. Wait until it finishes, then delete it.'], 409);
        }

        set_time_limit(300);
        $batchId = $batch->id;
        $filename = $batch->filename;

        $result = $deleter->delete($batch);

        $audit->log('import_deleted', null, ['batch_id' => $batchId, 'filename' => $filename] + $result);
        RefreshForecastJob::dispatch()->delay(now()->addSeconds(5));

        return response()->json($result);
    }

    public function errors(ImportBatch $batch): StreamedResponse
    {
        return response()->streamDownload(function () use ($batch) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Row in file', 'Reason', 'Child name', 'Address', 'Date measured'], ',', '"', '');

            $batch->errors()->orderBy('row_number')->chunk(1000, function ($errors) use ($out) {
                foreach ($errors as $e) {
                    fputcsv($out, [
                        $e->row_number,
                        CsvCell::safe($e->message),
                        CsvCell::safe($e->raw_data['child_name'] ?? ''),
                        CsvCell::safe($e->raw_data['address'] ?? ''),
                        CsvCell::safe($e->raw_data['date_measured'] ?? ''),
                    ], ',', '"', '');
                }
            });

            fclose($out);
        }, "import_{$batch->id}_errors.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
