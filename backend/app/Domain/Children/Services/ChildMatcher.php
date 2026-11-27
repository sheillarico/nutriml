<?php

namespace App\Domain\Children\Services;

use App\Domain\Children\Models\Child;
use App\Domain\Children\Models\Guardian;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Finds the existing child for a row, or creates one, so re-importing a list
 * (or importing next year's list) does not create duplicates.
 *
 * Identity = normalized name + date of birth. When there is no usable date of
 * birth, name + barangay is used instead.
 */
final class ChildMatcher
{
    /** @var array<string, int> */
    private array $childIds = [];

    /** @var array<string, int> */
    private array $guardianIds = [];

    public static function normalizeName(?string $name): string
    {
        return Str::upper(trim((string) preg_replace('/\s+/u', ' ', (string) $name)));
    }

    /**
     * @param array{name: string, dob: ?CarbonImmutable, sex: ?string, is_ip_group: bool,
     *              guardian_name: ?string, barangay_id: int, zone: ?string,
     *              address_raw: ?string, seq_no: ?int} $data
     */
    public function resolveId(array $data): int
    {
        $dob = $data['dob'];
        $key = $dob !== null
            ? $data['name'] . '|' . $dob->toDateString()
            : $data['name'] . '|b' . $data['barangay_id'];

        if (isset($this->childIds[$key])) {
            return $this->childIds[$key];
        }

        $guardianId = $this->guardianId($data['guardian_name'] ?? null);

        $query = Child::query()->where('full_name', $data['name']);
        if ($dob !== null) {
            $query->where('date_of_birth', $dob->toDateString());
        } else {
            $query->whereNull('date_of_birth')->where('barangay_id', $data['barangay_id']);
        }
        $child = $query->first();

        if ($child === null) {
            $child = Child::create([
                'seq_no'        => $data['seq_no'],
                'full_name'     => $data['name'],
                'sex'           => $data['sex'],
                'date_of_birth' => $dob?->toDateString(),
                'is_ip_group'   => $data['is_ip_group'],
                'guardian_id'   => $guardianId,
                'barangay_id'   => $data['barangay_id'],
                'zone'          => $data['zone'],
                'address_raw'   => $data['address_raw'],
            ]);
        } else {
            $fill = [];
            if ($child->sex === null && $data['sex'] !== null) {
                $fill['sex'] = $data['sex'];
            }
            if ($child->guardian_id === null && $guardianId !== null) {
                $fill['guardian_id'] = $guardianId;
            }
            if ($child->zone === null && $data['zone'] !== null) {
                $fill['zone'] = $data['zone'];
            }
            if ($fill !== []) {
                $child->update($fill);
            }
        }

        return $this->childIds[$key] = $child->id;
    }

    private function guardianId(?string $name): ?int
    {
        $name = self::normalizeName($name);
        if ($name === '') {
            return null;
        }

        return $this->guardianIds[$name] ??= Guardian::firstOrCreate(['full_name' => $name])->id;
    }
}
