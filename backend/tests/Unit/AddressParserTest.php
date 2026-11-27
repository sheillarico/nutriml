<?php

namespace Tests\Unit;

use App\Domain\Imports\Support\AddressParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AddressParserTest extends TestCase
{
    #[DataProvider('cases')]
    public function test_parses_address(string $raw, ?string $barangay, ?string $zone): void
    {
        $this->assertSame(['barangay' => $barangay, 'zone' => $zone], AddressParser::parse($raw));
    }

    public static function cases(): array
    {
        return [
            ['Zone 4B, Calalahan', 'Calalahan', '4B'],
            ['Zone 5,  Kinalansan', 'Kinalansan', '5'],
            ['Zone 1, Tawi-Tawi, Tagas', 'Tagas', '1'],
            ['Zone 6A-Adiangao Sjcs.', 'Adiangao', '6A'],
            ['Zone 2 Bagacay San Jose Cam.Sur', 'Bagacay', '2'],
            ['Zone 7, Sta. Cruz', 'Santa Cruz', '7'],
            ['Bahay, San Jose,Camarines Sur', 'Bahay', null],
            ['Minoro', 'Minoro', null],
            ['GK, Telegrafo', 'Telegrafo', null],
            ['Zone 3, San Antonio', 'San Antonio', '3'],
            ['Zone', null, null],
        ];
    }
}
