<?php

namespace App\Domain\Children\Exports;

use App\Domain\Children\Models\Measurement;

/** Writes records in the same 21-column layout as the original lists, so an export can be re-imported. */
final class RecordsCsvExporter
{
    public const HEADERS = [
        'CHILD SEQ.', "ADDRESS OR LOCATION OF CHILD'S RESIDENCE", 'NAME OF MOTHER OR CAREGIVER',
        'FULL NAME OF CHILD', 'Belongs to IP Group?', 'SEX', 'DATE OF BIRTH', 'DATE MEASURED',
        'WEIGHT', 'HEIGHT', 'Age in Month', 'Age in Days', 'Weight for Age Status',
        'Length/ Height for Age Status', 'Weight for Length/ Height Status', 'Deworming',
        'Vitamins', 'Immunization', 'Breastfeeding', 'Recent Illness', 'Feeding Program',
    ];

    public static function row(Measurement $m): array
    {
        $child = $m->child;
        $barangay = $m->barangay?->name ?? '';
        $zone = $child?->zone;

        return [
            $child?->seq_no,
            CsvCell::safe($zone ? "Zone {$zone}, {$barangay}" : $barangay),
            CsvCell::safe($child?->guardian?->full_name),
            CsvCell::safe($child?->full_name),
            $child?->is_ip_group ? 'YES' : 'NO',
            $child?->sex,
            $child?->date_of_birth?->format('M-d-Y'),
            $m->date_measured?->format('M-d-Y'),
            $m->weight,
            $m->height,
            $m->age_months,
            $m->age_days,
            $m->wfa_status,
            $m->hfa_status,
            $m->wfh_status,
            CsvCell::safe($m->deworming),
            CsvCell::safe($m->vitamins),
            CsvCell::safe($m->immunization),
            CsvCell::safe($m->breastfeeding),
            CsvCell::safe($m->recent_illness),
            CsvCell::safe($m->feeding_program),
        ];
    }
}
