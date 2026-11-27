<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Children\Services\DataResetter;
use App\Domain\Imports\Models\ImportBatch;
use App\Http\Controllers\Controller;
use App\Http\Requests\ResetDataRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class DataController extends Controller
{
    /** Deletes all collected data. Needs the typed phrase and the admin's own password. */
    public function reset(ResetDataRequest $request, DataResetter $resetter, AuditLogger $audit): JsonResponse
    {
        if (! Hash::check($request->validated()['password'], $request->user()->password)) {
            throw ValidationException::withMessages(['password' => 'The password is incorrect.']);
        }

        $importRunning = ImportBatch::query()
            ->where('status', 'processing')
            ->where('started_at', '>', now()->subHour())
            ->exists();
        if ($importRunning) {
            return response()->json(['message' => 'An import is still running. Wait until it finishes, then try again.'], 409);
        }

        set_time_limit(600);
        $removed = $resetter->wipe();

        $audit->log('data_wiped', null, $removed);

        return response()->json($removed);
    }
}
