<?php

namespace App\Domain\Children\Services;

use App\Domain\Children\Models\Child;
use App\Domain\Children\Models\Guardian;
use App\Domain\Children\Models\Measurement;
use App\Domain\Imports\Exceptions\RowRejected;
use App\Domain\Imports\Support\StatusNormalizer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Editing and deleting records. Every change keeps the derived values
 * (age, indicator flags, year, the child's barangay) consistent with the edited data.
 */
final class RecordEditor
{
    private const DAYS_PER_MONTH = 30.4375;
    private const MAX_AGE_MONTHS = 60;
    private const RISK_FIELDS = ['deworming', 'vitamins', 'immunization', 'breastfeeding', 'recent_illness', 'feeding_program'];

    /**
     * Edit one record. Child details (name, sex, birth date, caregiver, IP group, zone)
     * apply to all of the child's records; the rest applies to this record only.
     *
     * @throws RowRejected when the edit would make the data invalid
     */
    public function update(Measurement $measurement, array $d): Measurement
    {
        return DB::transaction(function () use ($measurement, $d) {
            $child = $measurement->child()->firstOrFail();
            $dobBefore = $child->date_of_birth?->toDateString();
            $guardianBefore = $child->guardian_id;

            $date = CarbonImmutable::parse($d['date_measured'])->toDateString();
            $clash = Measurement::query()
                ->where('child_id', $child->id)
                ->where('date_measured', $date)
                ->where('id', '!=', $measurement->id)
                ->exists();
            if ($clash) {
                throw new RowRejected('This child already has another record on that date.');
            }

            $wfa = $this->blankToNull($d['wfa_status'] ?? null);
            $hfa = $this->blankToNull($d['hfa_status'] ?? null);
            $wfh = $this->blankToNull($d['wfh_status'] ?? null);
            if ($wfa === null && $hfa === null && $wfh === null) {
                throw new RowRejected('Enter at least one nutrition status.');
            }

            $child->fill([
                'full_name'     => ChildMatcher::normalizeName($d['child_name']),
                'sex'           => $this->blankToNull($d['sex'] ?? null),
                'date_of_birth' => $d['date_of_birth'],
                'is_ip_group'   => (bool) ($d['is_ip_group'] ?? false),
                'zone'          => $this->blankToNull($d['zone'] ?? null),
                'guardian_id'   => $this->guardianId($d['guardian_name'] ?? null),
            ])->save();

            $measurement->fill([
                'barangay_id'    => (int) $d['barangay_id'],
                'date_measured'  => $date,
                'measured_year'  => (int) substr($date, 0, 4),
                'weight'         => $this->blankToNull($d['weight'] ?? null),
                'height'         => $this->blankToNull($d['height'] ?? null),
                'wfa_status'     => $wfa,
                'hfa_status'     => $hfa,
                'wfh_status'     => $wfh,
                'is_underweight' => StatusNormalizer::isUnderweight($wfa),
                'is_stunted'     => StatusNormalizer::isStunted($hfa),
                'is_wasted'      => StatusNormalizer::isWasted($wfh),
                'is_overweight'  => StatusNormalizer::isOverweight($wfh),
            ]);
            foreach (self::RISK_FIELDS as $field) {
                $measurement->{$field} = $this->blankToNull($d[$field] ?? null);
            }

            $this->applyAge($measurement, $child, $date);
            $measurement->save();

            if ($dobBefore !== $child->date_of_birth?->toDateString()) {
                $this->recomputeOtherAges($child, $measurement->id);
            }
            $this->syncChildBarangay($child);

            if ($guardianBefore !== null && $guardianBefore !== $child->guardian_id) {
                Guardian::withTrashed()->whereKey($guardianBefore)->whereDoesntHave('children')->forceDelete();
            }

            return $measurement->load(['child.guardian', 'barangay']);
        });
    }

    /**
     * Change the same fields on many records. Only fields that are filled in are changed.
     *
     * @param  array<int, int>  $ids
     * @return int number of records changed
     * @throws RowRejected when nothing was chosen
     */
    public function bulkUpdate(array $ids, array $changes): int
    {
        $m = [];
        if ($this->filled($changes, 'barangay_id')) {
            $m['barangay_id'] = (int) $changes['barangay_id'];
        }
        if ($this->filled($changes, 'wfa_status')) {
            $m['wfa_status'] = $changes['wfa_status'];
            $m['is_underweight'] = StatusNormalizer::isUnderweight($changes['wfa_status']);
        }
        if ($this->filled($changes, 'hfa_status')) {
            $m['hfa_status'] = $changes['hfa_status'];
            $m['is_stunted'] = StatusNormalizer::isStunted($changes['hfa_status']);
        }
        if ($this->filled($changes, 'wfh_status')) {
            $m['wfh_status'] = $changes['wfh_status'];
            $m['is_wasted'] = StatusNormalizer::isWasted($changes['wfh_status']);
            $m['is_overweight'] = StatusNormalizer::isOverweight($changes['wfh_status']);
        }
        foreach (self::RISK_FIELDS as $field) {
            if ($this->filled($changes, $field)) {
                $m[$field] = trim((string) $changes[$field]);
            }
        }

        $c = [];
        if ($this->filled($changes, 'zone')) {
            $c['zone'] = trim((string) $changes['zone']);
        }
        if (array_key_exists('is_ip_group', $changes) && $changes['is_ip_group'] !== null && $changes['is_ip_group'] !== '') {
            $c['is_ip_group'] = (bool) $changes['is_ip_group'];
        }

        if ($m === [] && $c === []) {
            throw new RowRejected('Choose at least one field to change.');
        }

        return DB::transaction(function () use ($ids, $m, $c) {
            $childIds = Measurement::query()->whereIn('id', $ids)->pluck('child_id')->unique()->values()->all();

            if ($m !== []) {
                Measurement::query()->whereIn('id', $ids)->update($m);
            }
            if ($c !== []) {
                foreach (array_chunk($childIds, 500) as $chunk) {
                    Child::query()->whereIn('id', $chunk)->update($c);
                }
            }
            if (isset($m['barangay_id'])) {
                foreach (Child::query()->whereIn('id', $childIds)->get() as $child) {
                    $this->syncChildBarangay($child);
                }
            }

            return Measurement::query()->whereIn('id', $ids)->count();
        });
    }

    /**
     * Delete records. scope "records": just these. scope "children": these children and
     * every record they have. A child left with no records is removed completely.
     *
     * @param  array<int, int>  $ids
     * @return array{records: int, children: int}
     */
    public function deleteRecords(array $ids, string $scope): array
    {
        return DB::transaction(function () use ($ids, $scope) {
            $childIds = Measurement::query()->whereIn('id', $ids)->pluck('child_id')->unique()->values()->all();

            $records = $scope === 'children'
                ? Measurement::query()->whereIn('child_id', $childIds)->delete()
                : Measurement::query()->whereIn('id', $ids)->delete();

            return ['records' => $records, 'children' => $this->removeOrphans($childIds)];
        });
    }

    /**
     * Permanently remove children (among $childIds) that have no records left,
     * and caregivers that are no longer linked to any child.
     *
     * @param  array<int, int>  $childIds
     * @return int number of children removed
     */
    public function removeOrphans(array $childIds): int
    {
        $removed = 0;
        $guardianIds = [];

        foreach (array_chunk($childIds, 1000) as $chunk) {
            $orphans = Child::withTrashed()
                ->whereIn('id', $chunk)
                ->whereDoesntHave('measurements')
                ->get(['id', 'guardian_id']);
            if ($orphans->isEmpty()) {
                continue;
            }

            $guardianIds = array_merge($guardianIds, $orphans->pluck('guardian_id')->filter()->all());
            $removed += Child::withTrashed()->whereIn('id', $orphans->pluck('id')->all())->forceDelete();
        }

        foreach (array_chunk(array_unique($guardianIds), 1000) as $chunk) {
            Guardian::withTrashed()->whereIn('id', $chunk)->whereDoesntHave('children')->forceDelete();
        }

        return $removed;
    }

    /** Age follows the child's date of birth and the date measured. */
    private function applyAge(Measurement $measurement, Child $child, string $date): void
    {
        if ($child->date_of_birth === null) {
            return;
        }

        $measured = CarbonImmutable::parse($date);
        $dob = CarbonImmutable::instance($child->date_of_birth);
        $days = (int) round(($measured->getTimestamp() - $dob->getTimestamp()) / 86400);

        if ($days < 0) {
            throw new RowRejected("The date measured ({$date}) cannot be before the date of birth.");
        }
        $months = (int) floor($days / self::DAYS_PER_MONTH);
        if ($months > self::MAX_AGE_MONTHS) {
            throw new RowRejected("The child would be {$months} months old on {$date}, above the 60-month limit.");
        }

        $measurement->age_days = $days;
        $measurement->age_months = $months;
    }

    private function recomputeOtherAges(Child $child, int $exceptId): void
    {
        foreach ($child->measurements()->where('id', '!=', $exceptId)->get() as $other) {
            $this->applyAge($other, $child, $other->date_measured->toDateString());
            $other->save();
        }
    }

    /** The child's barangay follows their most recent record. */
    private function syncChildBarangay(Child $child): void
    {
        $latest = Measurement::query()
            ->where('child_id', $child->id)
            ->orderByDesc('date_measured')
            ->first(['barangay_id']);

        if ($latest !== null && $child->barangay_id !== $latest->barangay_id) {
            $child->update(['barangay_id' => $latest->barangay_id]);
        }
    }

    private function guardianId(?string $name): ?int
    {
        $name = ChildMatcher::normalizeName($name);

        return $name === '' ? null : Guardian::firstOrCreate(['full_name' => $name])->id;
    }

    private function blankToNull(mixed $value): mixed
    {
        return ($value === null || (is_string($value) && trim($value) === '')) ? null : $value;
    }

    private function filled(array $data, string $key): bool
    {
        return isset($data[$key]) && $data[$key] !== '';
    }
}
