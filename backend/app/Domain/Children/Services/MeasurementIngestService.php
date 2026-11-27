<?php

namespace App\Domain\Children\Services;

use App\Domain\Children\Models\Barangay;
use App\Domain\Children\Models\Measurement;
use App\Domain\Imports\Exceptions\RowRejected;
use App\Domain\Imports\Support\AddressParser;
use App\Domain\Imports\Support\DateParser;
use App\Domain\Imports\Support\NumberParser;
use App\Domain\Imports\Support\StatusNormalizer;
use Carbon\CarbonImmutable;

/**
 * The single entry point for saving one measurement row, used by the CSV
 * import now and by the manual input form later.
 *
 * Input is an array keyed by HeaderMapper's internal keys (child_name, address,
 * date_measured, weight, ...), values as raw text.
 */
final class MeasurementIngestService
{
    private const DAYS_PER_MONTH = 30.4375;
    private const MAX_AGE_MONTHS = 60;
    private const DOB_TOLERANCE_DAYS = 31;

    /** @var array<string, int>|null */
    private ?array $barangayIds = null;

    public function __construct(private readonly ChildMatcher $matcher)
    {
    }

    /**
     * @return bool true if a measurement was created, false if it already existed
     * @throws RowRejected when the row cannot be used
     */
    public function ingest(array $row, ?int $batchId = null): bool
    {
        $name = ChildMatcher::normalizeName($row['child_name'] ?? null);
        if ($name === '') {
            throw new RowRejected('Missing child name');
        }

        $measured = DateParser::parse($row['date_measured'] ?? null);
        if ($measured === null) {
            throw new RowRejected('Unreadable date measured: "' . $this->shorten($row['date_measured'] ?? '') . '"');
        }

        $address = AddressParser::parse($row['address'] ?? null);
        $this->barangayIds ??= Barangay::query()->pluck('id', 'name')->all();
        if ($address['barangay'] === null || ! isset($this->barangayIds[$address['barangay']])) {
            throw new RowRejected('Barangay not recognized in address: "' . $this->shorten($row['address'] ?? '') . '"');
        }
        $barangayId = $this->barangayIds[$address['barangay']];

        [$ageDays, $dob] = $this->resolveAgeAndBirthDate($row, $measured);
        $ageMonths = $ageDays !== null ? (int) floor($ageDays / self::DAYS_PER_MONTH) : null;
        if ($ageMonths !== null && $ageMonths > self::MAX_AGE_MONTHS) {
            throw new RowRejected("Child is older than 60 months ({$ageMonths} months)");
        }

        $wfa = StatusNormalizer::wfa($row['wfa_status'] ?? null);
        $hfa = StatusNormalizer::hfa($row['hfa_status'] ?? null);
        $wfh = StatusNormalizer::wfh($row['wfh_status'] ?? null);
        foreach ([['wfa', 'wfa_status', 'weight-for-age'], ['hfa', 'hfa_status', 'height-for-age'], ['wfh', 'wfh_status', 'weight-for-height']] as [$indicator, $key, $label]) {
            if (StatusNormalizer::isUnrecognized($indicator, $row[$key] ?? null)) {
                throw new RowRejected("Unrecognized {$label} status: \"" . $this->shorten($row[$key]) . '"');
            }
        }
        if ($wfa === null && $hfa === null && $wfh === null) {
            throw new RowRejected('No usable nutrition status in this row');
        }

        $weight = NumberParser::decimal($row['weight'] ?? null);
        $height = NumberParser::decimal($row['height'] ?? null);
        $weight = ($weight !== null && $weight >= 1 && $weight <= 40) ? $weight : null;     // kg, children under 5
        $height = ($height !== null && $height >= 30 && $height <= 140) ? $height : null;   // cm

        $sex = strtoupper(substr(trim((string) ($row['sex'] ?? '')), 0, 1));
        $childId = $this->matcher->resolveId([
            'name'          => $name,
            'dob'           => $dob,
            'sex'           => in_array($sex, ['M', 'F'], true) ? $sex : null,
            'is_ip_group'   => in_array(strtoupper(trim((string) ($row['is_ip_group'] ?? ''))), ['YES', 'Y'], true),
            'guardian_name' => $row['guardian_name'] ?? null,
            'barangay_id'   => $barangayId,
            'zone'          => $address['zone'],
            'address_raw'   => $this->limit($row['address'] ?? null, 255),
            'seq_no'        => NumberParser::integer($row['seq_no'] ?? null),
        ]);

        $date = $measured->toDateString();
        if (Measurement::query()->where('child_id', $childId)->where('date_measured', $date)->exists()) {
            return false;   // same child, same day: already imported
        }

        Measurement::create([
            'child_id'        => $childId,
            'barangay_id'     => $barangayId,
            'import_batch_id' => $batchId,
            'date_measured'   => $date,
            'measured_year'   => $measured->year,
            'weight'          => $weight,
            'height'          => $height,
            'age_months'      => $ageMonths,
            'age_days'        => $ageDays,
            'wfa_status'      => $wfa,
            'hfa_status'      => $hfa,
            'wfh_status'      => $wfh,
            'is_underweight'  => StatusNormalizer::isUnderweight($wfa),
            'is_stunted'      => StatusNormalizer::isStunted($hfa),
            'is_wasted'       => StatusNormalizer::isWasted($wfh),
            'is_overweight'   => StatusNormalizer::isOverweight($wfh),
            'deworming'       => $this->limit($row['deworming'] ?? null, 255),
            'vitamins'        => $this->limit($row['vitamins'] ?? null, 255),
            'immunization'    => $this->limit($row['immunization'] ?? null, 255),
            'breastfeeding'   => $this->limit($row['breastfeeding'] ?? null, 20),
            'recent_illness'  => $this->limit($row['recent_illness'] ?? null, 255),
            'feeding_program' => $this->limit($row['feeding_program'] ?? null, 20),
        ]);

        return true;
    }

    /**
     * The CSV's "Age in Days" is reliable, but the "Date of Birth" column is not
     * (in the 2022 list it is wrong for almost every row). So the stated date of
     * birth is only trusted when it agrees with the age; otherwise the birth date
     * is derived from age and measurement date.
     *
     * @return array{0: ?int, 1: ?CarbonImmutable} [age in days, effective date of birth]
     */
    private function resolveAgeAndBirthDate(array $row, CarbonImmutable $measured): array
    {
        $ageDays = NumberParser::integer($row['age_days'] ?? null);
        if ($ageDays !== null && $ageDays < 0) {
            $ageDays = null;
        }
        $dobStated = DateParser::parse($row['date_of_birth'] ?? null);

        if ($dobStated !== null && $ageDays !== null) {
            $agreesWithAge = abs($this->daysBetween($measured, $dobStated) - $ageDays) <= self::DOB_TOLERANCE_DAYS;

            return [$ageDays, $agreesWithAge ? $dobStated : $measured->subDays($ageDays)];
        }
        if ($dobStated !== null) {
            $days = $this->daysBetween($measured, $dobStated);

            return $days >= 0 ? [$days, $dobStated] : [null, null];
        }
        if ($ageDays !== null) {
            return [$ageDays, $measured->subDays($ageDays)];
        }

        return [null, null];
    }

    private function daysBetween(CarbonImmutable $later, CarbonImmutable $earlier): int
    {
        return (int) round(($later->getTimestamp() - $earlier->getTimestamp()) / 86400);
    }

    private function limit(?string $value, int $max): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : mb_substr($value, 0, $max);
    }

    private function shorten(?string $value): string
    {
        return mb_substr(trim((string) $value), 0, 60);
    }
}
