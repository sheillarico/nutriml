<?php

namespace Tests\Unit;

use App\Domain\Imports\Support\HeaderMapper;
use PHPUnit\Framework\TestCase;

class HeaderMapperTest extends TestCase
{
    private function originalHeaders(): array
    {
        return [
            'CHILD SEQ.', "ADDRESS OR LOCATION OF CHILD'S RESIDENCE", 'NAME OF MOTHER OR CAREGIVER',
            'FULL NAME OF CHILD', 'Belongs to IP Group?', 'SEX', 'DATE OF BIRTH', 'DATE MEASURED',
            'WEIGHT', 'HEIGHT', 'Age in Month', 'Age in Days', 'Weight for Age Status',
            'Length/ Height for Age Status', 'Weight for Length/ Height Status', 'Deworming',
            'Vitamins', 'Immunization', 'Breastfeeding', 'Recent Illness', 'Feeding Program',
        ];
    }

    public function test_maps_all_original_headers(): void
    {
        $map = HeaderMapper::map($this->originalHeaders());

        $this->assertCount(21, $map);
        $this->assertSame('address', $map[1]);
        $this->assertSame('child_name', $map[3]);
        $this->assertSame('hfa_status', $map[13]);
        $this->assertSame('wfh_status', $map[14]);
        $this->assertSame([], HeaderMapper::missingRequired($map));
    }

    public function test_ignores_bom_case_and_spacing(): void
    {
        $map = HeaderMapper::map(["\xEF\xBB\xBFfull  name of child", ' date measured ', 'WEIGHT', 'height', 'address']);

        $this->assertSame('child_name', $map[0]);
        $this->assertSame('date_measured', $map[1]);
        $this->assertSame([], HeaderMapper::missingRequired($map));
    }

    public function test_reports_missing_required_columns(): void
    {
        $headers = array_values(array_diff($this->originalHeaders(), ['WEIGHT']));

        $this->assertSame(['weight'], HeaderMapper::missingRequired(HeaderMapper::map($headers)));
    }
}
