<?php

namespace App\Domain\Children\Queries;

use App\Domain\Children\Models\Measurement;
use Illuminate\Database\Eloquent\Builder;

/** The filters and sorting shared by the Records page and the CSV export. */
final class RecordQuery
{
    /**
     * Nutrition statuses sort by severity: ascending lists the most severe first.
     * (Alphabetical order would put "MUW" before "N" before "SUW", which means nothing.)
     */
    private const STATUS_ORDER = [
        'wfa' => ['column' => 'wfa_status', 'order' => ['SUW', 'MUW', 'N']],
        'hfa' => ['column' => 'hfa_status', 'order' => ['SSt', 'MSt', 'N', 'T']],
        'wfh' => ['column' => 'wfh_status', 'order' => ['SW/SAM', 'MW/MAM', 'N', 'OW', 'Ob']],
    ];

    /** Filtered, unordered (used by the export, which reads in chunks). */
    public static function filtered(array $filters): Builder
    {
        $query = Measurement::query();

        if (! empty($filters['search'])) {
            $term = '%' . addcslashes((string) $filters['search'], '%_\\') . '%';
            $query->whereHas('child', fn (Builder $c) => $c->where('full_name', 'like', $term));
        }
        if (! empty($filters['barangay_id'])) {
            $query->where('measurements.barangay_id', (int) $filters['barangay_id']);
        }
        if (! empty($filters['year'])) {
            $query->where('measurements.measured_year', (int) $filters['year']);
        }

        // Columns are written with the table name because sorting may join other tables.
        switch ($filters['status'] ?? null) {
            case 'underweight':
                $query->where('measurements.is_underweight', true);
                break;
            case 'stunted':
                $query->where('measurements.is_stunted', true);
                break;
            case 'wasted':
                $query->where('measurements.is_wasted', true);
                break;
            case 'overweight':
                $query->where('measurements.is_overweight', true);
                break;
            case 'any':
                $query->where(function (Builder $w) {
                    $w->where('measurements.is_underweight', true)
                        ->orWhere('measurements.is_stunted', true)
                        ->orWhere('measurements.is_wasted', true);
                });
                break;
        }

        return $query;
    }

    /** Filtered and sorted, with the relations the table needs. Default: newest first. */
    public static function ordered(array $filters): Builder
    {
        $query = self::filtered($filters)->select('measurements.*')->with(['child.guardian', 'barangay']);

        $sort = $filters['sort'] ?? null;
        $dir = ($filters['direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
        if ($sort === null) {
            $sort = 'date';
            $dir = 'desc';
        }

        switch ($sort) {
            case 'name':
                $query->join('children', 'children.id', '=', 'measurements.child_id');
                self::orderColumn($query, 'children.full_name', $dir);
                break;
            case 'sex':
                $query->join('children', 'children.id', '=', 'measurements.child_id');
                self::orderColumn($query, 'children.sex', $dir);
                break;
            case 'barangay':
                $query->join('barangays', 'barangays.id', '=', 'measurements.barangay_id');
                self::orderColumn($query, 'barangays.name', $dir);
                break;
            case 'age':
                self::orderColumn($query, 'measurements.age_months', $dir);
                break;
            case 'weight':
                self::orderColumn($query, 'measurements.weight', $dir);
                break;
            case 'height':
                self::orderColumn($query, 'measurements.height', $dir);
                break;
            case 'immunization':
                self::orderColumn($query, 'measurements.immunization', $dir);
                break;
            case 'feeding':
                self::orderColumn($query, 'measurements.feeding_program', $dir);
                break;
            case 'wfa':
            case 'hfa':
            case 'wfh':
                self::orderStatus($query, self::STATUS_ORDER[$sort], $dir);
                break;
            case 'date':
            default:
                $query->orderBy('measurements.date_measured', $dir);
                $sort = 'date';
        }

        // Stable order for rows that tie on the chosen column.
        if ($sort !== 'date') {
            $query->orderByDesc('measurements.date_measured');
        }

        return $query->orderByDesc('measurements.id');
    }

    /** Empty values always go last, in either direction. $dir is already limited to asc/desc. */
    private static function orderColumn(Builder $query, string $column, string $dir): void
    {
        $query->orderByRaw("({$column} IS NULL) asc")->orderBy($column, $dir);
    }

    /** @param array{column: string, order: array<int, string>} $spec */
    private static function orderStatus(Builder $query, array $spec, string $dir): void
    {
        $column = 'measurements.' . $spec['column'];
        $case = 'CASE ' . $column;
        foreach ($spec['order'] as $position => $code) {
            $case .= " WHEN '" . $code . "' THEN " . ($position + 1);
        }
        $case .= ' ELSE 99 END';

        $query->orderByRaw("({$column} IS NULL) asc")->orderByRaw("{$case} {$dir}");
    }
}
