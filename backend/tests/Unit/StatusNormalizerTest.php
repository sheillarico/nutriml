<?php

namespace Tests\Unit;

use App\Domain\Imports\Support\StatusNormalizer;
use PHPUnit\Framework\TestCase;

class StatusNormalizerTest extends TestCase
{
    public function test_weight_for_age(): void
    {
        $this->assertSame('N', StatusNormalizer::wfa('N'));
        $this->assertSame('MUW', StatusNormalizer::wfa(' muw '));
        $this->assertSame('SUW', StatusNormalizer::wfa('Severely Underweight'));
        $this->assertNull(StatusNormalizer::wfa('Use the WL/H column'));
        $this->assertNull(StatusNormalizer::wfa('Missing information'));
        $this->assertNull(StatusNormalizer::wfa(null));
    }

    public function test_height_for_age(): void
    {
        $this->assertSame('MSt', StatusNormalizer::hfa('MSt'));
        $this->assertSame('SSt', StatusNormalizer::hfa('SSt'));
        $this->assertSame('T', StatusNormalizer::hfa('T'));
        $this->assertNull(StatusNormalizer::hfa('Missing information'));
    }

    public function test_weight_for_height(): void
    {
        $this->assertSame('MW/MAM', StatusNormalizer::wfh('MW/MAM'));
        $this->assertSame('SW/SAM', StatusNormalizer::wfh('SW/SAM'));
        $this->assertSame('OW', StatusNormalizer::wfh('OW'));
        $this->assertSame('Ob', StatusNormalizer::wfh('Ob'));
        $this->assertNull(StatusNormalizer::wfh('Check data'));
    }

    public function test_indicator_flags(): void
    {
        $this->assertTrue(StatusNormalizer::isUnderweight('SUW'));
        $this->assertFalse(StatusNormalizer::isUnderweight('N'));
        $this->assertNull(StatusNormalizer::isUnderweight(null));
        $this->assertTrue(StatusNormalizer::isStunted('MSt'));
        $this->assertFalse(StatusNormalizer::isStunted('T'));
        $this->assertTrue(StatusNormalizer::isWasted('SW/SAM'));
        $this->assertFalse(StatusNormalizer::isWasted('Ob'));
        $this->assertTrue(StatusNormalizer::isOverweight('Ob'));
        $this->assertFalse(StatusNormalizer::isOverweight('N'));
    }

    public function test_unrecognized_text_is_flagged_but_missing_markers_are_not(): void
    {
        $this->assertTrue(StatusNormalizer::isUnrecognized('wfa', 'banana'));
        $this->assertFalse(StatusNormalizer::isUnrecognized('wfa', 'Missing information'));
        $this->assertFalse(StatusNormalizer::isUnrecognized('wfa', ''));
        $this->assertFalse(StatusNormalizer::isUnrecognized('wfa', 'MUW'));
    }
}
