<?php

namespace Tests\Unit;

use App\Domain\Imports\Support\NumberParser;
use PHPUnit\Framework\TestCase;

class NumberParserTest extends TestCase
{
    public function test_decimal(): void
    {
        $this->assertSame(15.1, NumberParser::decimal('15.1'));
        $this->assertSame(6.5, NumberParser::decimal('6.,5'));
        $this->assertSame(11.5, NumberParser::decimal('11,5'));
        $this->assertNull(NumberParser::decimal('Missing information'));
        $this->assertNull(NumberParser::decimal(''));
        $this->assertNull(NumberParser::decimal(null));
        $this->assertNull(NumberParser::decimal('abc'));
    }

    public function test_integer(): void
    {
        $this->assertSame(1325, NumberParser::integer('1325.0'));
        $this->assertNull(NumberParser::integer('nan'));
    }
}
