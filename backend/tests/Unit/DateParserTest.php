<?php

namespace Tests\Unit;

use App\Domain\Imports\Support\DateParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DateParserTest extends TestCase
{
    #[DataProvider('cases')]
    public function test_parse(?string $raw, ?string $expected): void
    {
        $this->assertSame($expected, DateParser::parse($raw)?->toDateString());
    }

    public static function cases(): array
    {
        return [
            ['Jun-05-2021', '2021-06-05'],
            ['Jan-20-25',   '2025-01-20'],
            ['Sep-22-21',   '2021-09-22'],
            ['01-20-2025',  '2025-01-20'],
            ['2025-01-20',  '2025-01-20'],
            ['CALABANGA',   null],
            ['Feb-30-2025', null],
            ['',            null],
            [null,          null],
        ];
    }
}
