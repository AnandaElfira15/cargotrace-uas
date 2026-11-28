<?php

namespace App\Console\Commands;

use App\Models\Shipment;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Command;

class SeedDemoData extends Command
{
    protected $signature = 'cargotrace:seed-demo {--force : Seed even if shipments already exist}';

    protected $description = 'Load the synthetic demo data once (skips if shipments already exist).';

    public function handle(): int
    {
        if (! $this->option('force') && Shipment::query()->exists()) {
            $this->info('Demo data already present - skipping.');

            return self::SUCCESS;
        }

        $this->call('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]);

        return self::SUCCESS;
    }
}
