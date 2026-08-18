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
        
        $oddsData = $service->fetchNbaTotals();
        
        if (empty($oddsData)) {
            $this->info('No odds data received.');
            return;
        }

        $this->info('Received odds for ' . count($oddsData) . ' upcoming events.');
        
        $source = \App\Models\Source::where('name', 'oddsapi')->first();
        if (!$source) {
            $this->error('Source oddsapi not found.');
            return;
        }

        $savedCount = 0;

        foreach ($oddsData as $match) {
            $homeTeam = \App\Models\Team::where('name', $match['home_team'])->first();
            $awayTeam = \App\Models\Team::where('name', $match['away_team'])->first();

            if (!$homeTeam || !$awayTeam) {
                // Пытаемся найти по аббревиатуре, если имена не совпадают
                // Для The Odds API имена обычно полные
                continue;
            }

            // Находим игру
            $game = \App\Models\Game::where('home_team_id', $homeTeam->id)
                ->where('away_team_id', $awayTeam->id)
                ->where('scheduled_at', '>=', now()->startOfDay())
                ->first();

            if (!$game) {
                continue;
            }

            foreach ($match['bookmakers'] as $bookmaker) {
                foreach ($bookmaker['markets'] as $market) {
                    if ($market['key'] === 'totals') {
                        $over = collect($market['outcomes'])->firstWhere('name', 'Over');
                        $under = collect($market['outcomes'])->firstWhere('name', 'Under');

                        if ($over && $under) {
                            \App\Models\OddsData::updateOrCreate(
                                [
                                    'game_id' => $game->id,
                                    'source_id' => $source->id,
                                    'bookmaker_name' => $bookmaker['key'],
                                    'total_line' => $over['point'],
                                ],
                                [
                                    'over_odds' => $over['price'],
                                    'under_odds' => $under['price'],
                                    'fetched_at' => now(),
                                    'is_main_line' => true, // Временно все делаем основными
                                ]
                            );
                            $savedCount++;
                        }
                    }
                }
            }
        }
        
        $this->info("Odds sync completed successfully. Saved/Updated $savedCount odds records.");
    }
}
