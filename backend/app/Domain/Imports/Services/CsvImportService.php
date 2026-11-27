<?php

namespace App\Domain\Imports\Services;

use App\Domain\Children\Services\MeasurementIngestService;
use App\Domain\Imports\Exceptions\RowRejected;
use App\Domain\Imports\Models\ImportBatch;
use App\Domain\Imports\Models\ImportError;
use App\Domain\Imports\Support\HeaderMapper;
use Illuminate\Support\Str;
use Throwable;

/**
 * Streams a CSV file row by row (constant memory), saves each valid row
 * through MeasurementIngestService and records every rejected row.
 */
final class CsvImportService
{
    private const PROGRESS_EVERY = 500;

    public function __construct(private readonly MeasurementIngestService $ingest)
    {
    }

    public function run(ImportBatch $batch): ImportBatch
    {
        $handle = $batch->stored_path ? @fopen($batch->stored_path, 'rb') : false;
        if ($handle === false) {
            return $this->fail($batch, 'The uploaded file could not be opened.');
        }

        $batch->update(['status' => 'processing', 'started_at' => now()]);

        try {
            $firstLine = (string) fgets($handle);
            rewind($handle);
            $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

            $headers = fgetcsv($handle, 0, $delimiter, '"', '');
            if ($headers === false || $headers === [null]) {
                return $this->fail($batch, 'The file is empty.');
            }

            $map = HeaderMapper::map(array_map(fn ($h) => $this->utf8((string) $h), $headers));
            $missing = HeaderMapper::missingRequired($map);
            if ($missing !== []) {
                return $this->fail($batch, 'Missing required columns: ' . implode(', ', $missing));
            }

            $total = $created = $skipped = $failed = 0;
            $line = 1;

            while (($cells = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
                $line++;
                if ($this->isBlank($cells)) {
                    continue;
                }
                $total++;

                $row = [];
                foreach ($map as $index => $key) {
                    $row[$key] = isset($cells[$index]) ? $this->utf8(trim($cells[$index])) : null;
                }

                try {
                    $this->ingest->ingest($row, $batch->id) ? $created++ : $skipped++;
                } catch (RowRejected $e) {
                    $failed++;
                    $this->logError($batch, $line, $row, $e->getMessage());
                } catch (Throwable $e) {
                    $failed++;
                    $this->logError($batch, $line, $row, 'Unexpected error: ' . $e->getMessage());
                }

                if ($total % self::PROGRESS_EVERY === 0) {
                    $this->saveCounts($batch, $total, $created, $skipped, $failed);
                }
            }
        } finally {
            fclose($handle);
        }

        $this->saveCounts($batch, $total, $created, $skipped, $failed);
        $batch->update(['status' => 'completed', 'finished_at' => now()]);

        return $batch->refresh();
    }

    private function saveCounts(ImportBatch $batch, int $total, int $created, int $skipped, int $failed): void
    {
        $batch->update([
            'total_rows'   => $total,
            'success_rows' => $created,
            'skipped_rows' => $skipped,
            'failed_rows'  => $failed,
        ]);
    }

    private function fail(ImportBatch $batch, string $message): ImportBatch
    {
        ImportError::create([
            'import_batch_id' => $batch->id,
            'row_number'      => 0,
            'raw_data'        => null,
            'message'         => $message,
        ]);
        $batch->update(['status' => 'failed', 'finished_at' => now()]);

        return $batch->refresh();
    }

    private function logError(ImportBatch $batch, int $line, array $row, string $message): void
    {
        ImportError::create([
            'import_batch_id' => $batch->id,
            'row_number'      => $line,
            'raw_data'        => $row,
            'message'         => Str::limit($message, 480),
        ]);
    }

    private function isBlank(array $cells): bool
    {
        foreach ($cells as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    /** Excel on Windows often saves CSV as Windows-1252, not UTF-8. */
    private function utf8(string $value): string
    {
        return mb_check_encoding($value, 'UTF-8') ? $value : mb_convert_encoding($value, 'UTF-8', 'Windows-1252');
    }
}
