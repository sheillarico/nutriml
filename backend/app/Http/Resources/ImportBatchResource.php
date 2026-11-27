<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ImportBatchResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'filename'     => $this->filename,
            'source'       => $this->source,
            'status'       => $this->status,
            'total_rows'   => $this->total_rows,
            'success_rows' => $this->success_rows,
            'skipped_rows' => $this->skipped_rows,
            'failed_rows'  => $this->failed_rows,
            'uploaded_by'  => $this->user?->name,
            'created_at'   => $this->created_at?->toIso8601String(),
            'started_at'   => $this->started_at?->toIso8601String(),
            'finished_at'  => $this->finished_at?->toIso8601String(),
        ];
    }
}
