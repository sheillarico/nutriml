<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** One row of the Records table: a measurement together with its child. */
class RecordResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'child_id'        => $this->child_id,
            'name'            => $this->child?->full_name,
            'sex'             => $this->child?->sex,
            'date_of_birth'   => $this->child?->date_of_birth?->toDateString(),
            'is_ip_group'     => (bool) $this->child?->is_ip_group,
            'guardian'        => $this->child?->guardian?->full_name,
            'barangay_id'     => $this->barangay_id,
            'barangay'        => $this->barangay?->name,
            'zone'            => $this->child?->zone,
            'date_measured'   => $this->date_measured?->toDateString(),
            'age_months'      => $this->age_months,
            'weight'          => $this->weight,
            'height'          => $this->height,
            'wfa_status'      => $this->wfa_status,
            'hfa_status'      => $this->hfa_status,
            'wfh_status'      => $this->wfh_status,
            'deworming'       => $this->deworming,
            'vitamins'        => $this->vitamins,
            'immunization'    => $this->immunization,
            'breastfeeding'   => $this->breastfeeding,
            'recent_illness'  => $this->recent_illness,
            'feeding_program' => $this->feeding_program,
        ];
    }
}
