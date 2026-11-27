<?php

namespace App\Console\Commands;

use App\Domain\Children\Models\Child;
use App\Domain\Predictions\Services\PredictorClient;
use App\Jobs\Domain\Predictions\Jobs\PredictChildrenJob;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:predict-all-children {--sync : Run synchronously instead of dispatching to the queue} {--batch-size= : Children per batch (default from config)}')]
#[Description('Run ML predictions for all children that have at least one measurement')]
class PredictAllChildren extends Command
{
    public function handle(PredictorClient $client): int
    {
        // 1. Health check
        $this->info('Checking predictor service health...');
        if (!$client->isHealthy()) {
            $this->error('The Python predictor service is not reachable or has no model loaded.');
            $this->error('Make sure it is running: cd ml_service && uvicorn app.main:app --port 8001');
            return self::FAILURE;
        }

        $health = $client->health();
        $this->info("Predictor OK — model version: {$health['model_version']}");

        // 2. Get all child IDs that have at least one measurement
        $childIds = Child::whereHas('measurements')->pluck('id')->all();

        if (empty($childIds)) {
            $this->warn('No children with measurements found in the database.');
            return self::SUCCESS;
        }

        $batchSize = (int) ($this->option('batch-size') ?: config('services.predictor.batch_size', 200));
        $batches = array_chunk($childIds, $batchSize);

        $this->info(sprintf('Dispatching %d children in %d batch(es) of up to %d...', count($childIds), count($batches), $batchSize));

        $sync = $this->option('sync');
        $bar = $this->output->createProgressBar(count($batches));
        $bar->start();

        foreach ($batches as $batch) {
            $job = new PredictChildrenJob($batch);
            if ($sync) {
                $job->handle($client);
            } else {
                dispatch($job);
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info($sync ? 'All predictions completed.' : 'All batches dispatched to the queue. Run `php artisan queue:work` to process them.');

        return self::SUCCESS;
    }
}
