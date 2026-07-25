<?php

namespace App\Console\Commands;

use App\Jobs\ProcessPendingShipmentsJob;
use Illuminate\Console\Command;

class ProcessPendingShipmentsCommand extends Command
{
    protected $signature = 'shipments:process {--limit=50}';

    protected $description = 'Dispatch a job to process all pending shipments';

    public function handle(): int
    {
        $limit = (int) $this->option('limit');

        ProcessPendingShipmentsJob::dispatch($limit);

        $this->info("Dispatched ProcessPendingShipmentsJob with limit={$limit}.");

        return self::SUCCESS;
    }
}
