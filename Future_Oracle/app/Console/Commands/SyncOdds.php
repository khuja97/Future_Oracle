<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\OddsApiService;

class SyncOdds extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sync:odds';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch latest NBA totals lines from Odds API';

    /**
     * Execute the console command.
     */
    public function handle(OddsApiService $service)
    {
        $this->info('Starting Odds API sync...');
        
        $odds = $service->fetchNbaTotals();
        
        if (empty($odds)) {
            $this->info('No odds data received.');
            return;
        }

        $this->info('Received odds for ' . count($odds) . ' upcoming events.');
        
        // TODO: Парсинг ответа и сохранение в таблицу odds_data
        
        $this->info('Odds sync completed successfully.');
    }
}
