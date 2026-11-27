<?php

namespace App\Domain\Children\Services;

use App\Domain\Children\Models\Child;
use App\Domain\Children\Models\Guardian;
use App\Domain\Children\Models\Measurement;
use App\Domain\Imports\Models\ImportBatch;
use App\Domain\Imports\Models\ImportError;
use App\Domain\Predictions\Models\BarangayForecast;
use App\Domain\Predictions\Models\MunicipalityForecast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Removes ALL collected data: records, children, caregivers, import history, saved forecasts
 * and the CSV files uploaded through the website.
 *
 * Kept on purpose: user accounts, the list of barangays, and the audit log.
 */
final class DataResetter
{
    /** @return array{records: int, children: int, guardians: int, imports: int} what was removed */
    public function wipe(): array
    {
        $counts = DB::transaction(function () {
            $counts = [
                'records'   => Measurement::query()->count(),
                'children'  => Child::withTrashed()->count(),
                'guardians' => Guardian::withTrashed()->count(),
                'imports'   => ImportBatch::query()->count(),
            ];

            // delete() instead of truncate(): truncate cannot run inside a transaction or on tables with foreign keys
            Measurement::query()->delete();
            Child::withTrashed()->forceDelete();
            Guardian::withTrashed()->forceDelete();
            ImportError::query()->delete();
            ImportBatch::query()->delete();
            BarangayForecast::query()->delete();
            MunicipalityForecast::query()->delete();

            return $counts;
        });

        // Only the website's own upload folder. Files imported from elsewhere are never touched.
        Storage::delete(Storage::files('imports'));

        return $counts;
    }
}
