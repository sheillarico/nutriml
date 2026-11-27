<?php

namespace Database\Seeders;

use App\Domain\Children\Models\Barangay;
use App\Domain\Imports\Support\AddressParser;
use Illuminate\Database\Seeder;

class BarangaySeeder extends Seeder
{
    public function run(): void
    {
        foreach (AddressParser::BARANGAYS as $name) {
            Barangay::firstOrCreate(['name' => $name]);
        }
    }
}
