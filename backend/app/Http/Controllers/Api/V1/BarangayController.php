<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Children\Models\Barangay;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class BarangayController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => Barangay::query()->orderBy('name')->get(['id', 'name'])]);
    }
}
