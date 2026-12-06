<?php

namespace App\Console\Commands;

use App\Services\FounderService;
use Illuminate\Console\Command;

/**
 * CLI wrapper for importing accepted Founders from a Tally CSV export.
 * Shares core invitation logic with the Admin Dashboard visual CSV importer.
 *
 * Usage: php artisan founders:import /path/to/tally-export.csv
 */
class ImportFoundersCommand extends Command
{
    protected $signature = 'founders:import {file : Path to the Tally CSV export file}';
    protected $description = 'Import accepted founders from a Tally CSV file and send their activation invitation';

    public function handle(FounderService $founderService): int
    {
        $filePath = (string) $this->argument('file');

        if (! file_exists($filePath)) {
            $this->error("File not found: {$filePath}");
            return 1;
        }

        $result = $founderService->importFromCsvPath($filePath);

        if (! empty($result['error_message'])) {
            $this->error($result['error_message']);
            return 1;
        }

        $this->info("Done. Imported: {$result['imported']}, Skipped: {$result['skipped']}, Errors: {$result['errors']}");
        return 0;
    }
}
