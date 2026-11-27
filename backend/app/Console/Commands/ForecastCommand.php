<?php

namespace App\Console\Commands;

use App\Domain\Predictions\Services\ForecastService;
use Illuminate\Console\Command;
use Throwable;

class ForecastCommand extends Command
{
    protected $signature = 'nutriml:forecast';

    protected $description = 'Ask the Python service for next year\'s forecast per barangay and for the municipality, and save it';

    public function handle(ForecastService $service): int
    {
        try {
            $result = $service->run();
        } catch (Throwable $e) {
            $this->error('Forecast failed: ' . $e->getMessage());
            $this->line('Is the Python service running, and is PREDICTOR_API_KEY the same in both places?');

            return self::FAILURE;
        }

        $pct = fn (?float $v) => $v === null ? '-' : number_format($v * 100, 1) . '%';

        $this->info("Municipality forecast for {$result['target_year']}");
        $table = [];
        foreach ($result['indicators'] as $indicator => $data) {
            $m = $data['municipality'];
            $mae = $data['backtest']['mae_by_method'][$data['method']] ?? null;
            $table[] = [
                $indicator, $data['method'], $pct($m['last_year_rate']), $pct($m['predicted_rate']),
                $pct($m['lower']) . ' to ' . $pct($m['upper']), $mae === null ? '-' : number_format($mae * 100, 1) . ' pts',
            ];
        }
        $this->table(['Indicator', 'Method', 'Last year', 'Forecast', 'Range', 'Typical barangay error'], $table);

        foreach ($result['warnings'] as $warning) {
            $this->warn($warning);
        }

        if (isset($result['indicators']['any'])) {
            $barangays = $result['indicators']['any']['barangays'];
            usort($barangays, fn ($a, $b) => $b['predicted_rate'] <=> $a['predicted_rate']);
            $this->newLine();
            $this->info("Highest forecast 'any malnutrition' rates, {$result['target_year']}");
            $this->table(
                ['Barangay', 'Last year', 'Forecast', 'Range', 'Note'],
                array_map(fn ($b) => [
                    $b['barangay'], $pct($b['last_year_rate']), $pct($b['predicted_rate']),
                    $pct($b['lower']) . ' to ' . $pct($b['upper']), $b['low_data'] ? 'few children measured' : '',
                ], array_slice($barangays, 0, 8))
            );
        }

        $this->info('Saved to barangay_forecasts and municipality_forecasts.');

        return self::SUCCESS;
    }
}
