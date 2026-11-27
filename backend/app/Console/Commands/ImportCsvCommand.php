<?php

namespace App\Console\Commands;

use App\Domain\Imports\Models\ImportBatch;
use App\Domain\Imports\Models\ImportError;
use App\Domain\Imports\Services\CsvImportService;
use App\Models\User;
use Illuminate\Console\Command;

class ImportCsvCommand extends Command
{
    protected $signature = 'nutriml:import {file : Path to the CSV file} {--user= : ID of the user who owns the import}';

    protected $description = 'Import a children/measurements CSV file (runs immediately, without the queue)';

    public function handle(CsvImportService $service): int
    {
        $path = realpath((string) $this->argument('file'));
        if ($path === false || ! is_file($path)) {
            $this->error('File not found: ' . $this->argument('file'));

            return self::FAILURE;
        }

        $user = $this->option('user') ? User::find($this->option('user')) : User::query()->orderBy('id')->first();
        if ($user === null) {
            $this->error('No user found. Run: php artisan db:seed');

            return self::FAILURE;
        }

        $batch = ImportBatch::create([
            'user_id'     => $user->id,
            'source'      => 'csv',
            'filename'    => basename($path),
            'stored_path' => $path,
            'status'      => 'pending',
        ]);

        $this->info('Importing ' . basename($path) . ' ... (this can take a minute or two)');
        $started = microtime(true);
        $batch = $service->run($batch);

        $this->newLine();
        $this->table(['Result', 'Rows'], [
            ['Status', $batch->status],
            ['Rows read', $batch->total_rows],
            ['Measurements created', $batch->success_rows],
            ['Duplicates skipped', $batch->skipped_rows],
            ['Rows rejected', $batch->failed_rows],
            ['Seconds', round(microtime(true) - $started, 1)],
        ]);

        $errors = ImportError::query()
            ->where('import_batch_id', $batch->id)
            ->selectRaw('message, COUNT(*) as total')
            ->groupBy('message')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        if ($errors->isNotEmpty()) {
            $this->warn('Most common reasons rows were rejected:');
            $this->table(['Reason', 'Rows'], $errors->map(fn ($e) => [$e->message, $e->total])->all());
        }

        return $batch->status === 'completed' ? self::SUCCESS : self::FAILURE;
    }
}
