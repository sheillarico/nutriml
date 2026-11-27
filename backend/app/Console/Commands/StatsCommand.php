<?php

namespace App\Console\Commands;

use App\Domain\Analytics\Services\BarangayYearStats;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class StatsCommand extends Command
{
    protected $signature = 'nutriml:stats';

    protected $description = 'Show malnutrition rates per year for the whole municipality, and the worst barangays in the latest year';

    public function handle(BarangayYearStats $stats): int
    {
        $rows = $stats->rows();
        if ($rows === []) {
            $this->error('No measurements yet. Run: php artisan nutriml:import <file.csv>');

            return self::FAILURE;
        }

        $measured = DB::table('measurements')
            ->selectRaw('measured_year, COUNT(*) AS c')
            ->groupBy('measured_year')
            ->pluck('c', 'measured_year');

        $this->info('Municipality rates by year (all barangays)');
        $table = [];
        foreach ($stats->municipalityByYear($rows) as $year => $byIndicator) {
            $rate = fn (string $k) => isset($byIndicator[$k]) && $byIndicator[$k]['n'] > 0
                ? number_format($byIndicator[$k]['cases'] / $byIndicator[$k]['n'] * 100, 1) . '%'
                : '-';
            $table[] = [$year, $measured[$year] ?? 0, $rate('underweight'), $rate('stunting'),
                $rate('wasting'), $rate('overweight'), $rate('any')];
        }
        $this->table(['Year', 'Measurements', 'Underweight', 'Stunted', 'Wasted', 'Overweight', 'Any'], $table);

        $latest = max(array_column($rows, 'year'));
        $worst = array_values(array_filter($rows, fn ($r) => $r['year'] === $latest && $r['indicator'] === 'any'));
        usort($worst, fn ($a, $b) => ($b['cases'] / $b['n']) <=> ($a['cases'] / $a['n']));

        $this->newLine();
        $this->info("Highest 'any malnutrition' rates by barangay, {$latest}");
        $this->table(
            ['Barangay', 'Children', 'Rate'],
            array_map(fn ($r) => [$r['barangay'], $r['n'], number_format($r['cases'] / $r['n'] * 100, 1) . '%'], array_slice($worst, 0, 8))
        );

        return self::SUCCESS;
    }
}
