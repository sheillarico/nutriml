<?php

namespace App\Domain\Imports\Services;

use App\Domain\Children\Models\Measurement;
use App\Domain\Children\Services\RecordEditor;
use App\Domain\Imports\Models\ImportBatch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Removes an import and everything it added: its records, children that are left with
 * no records, its error list and (for website uploads) the stored file.
 *
 * Records that already existed before the import belong to an earlier import and stay.
 */
final class ImportDeleter
{
    public function __construct(private readonly RecordEditor $editor)
    {
    }

    /** @return array{records: int, children: int} */
    public function delete(ImportBatch $batch): array
    {
        $stats = DB::transaction(function () use ($batch) {
            $childIds = Measurement::query()
                ->where('import_batch_id', $batch->id)
                ->distinct()
                ->pluck('child_id')
                ->all();

            $records = Measurement::query()->where('import_batch_id', $batch->id)->delete();
            $children = $this->editor->removeOrphans($childIds);

            $batch->delete();   // its error list is removed with it

            return ['records' => $records, 'children' => $children];
        });

        $this->deleteStoredFile($batch);

        return $stats;
    }

    /** Only files inside the app's own upload folder are deleted, never a file the admin imported from elsewhere. */
    private function deleteStoredFile(ImportBatch $batch): void
    {
        $folder = realpath(Storage::path('imports'));
        $file = $batch->stored_path ? realpath($batch->stored_path) : false;

        if ($folder !== false && $file !== false && str_starts_with($file, $folder . DIRECTORY_SEPARATOR)) {
            @unlink($file);
        }
    }
}
