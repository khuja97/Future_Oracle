<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\BallDontLieService;
use App\Models\Game;
use App\Models\Team;

class SyncBallDontLie extends Command
{
    protected $signature = 'sync:balldontlie';
    protected $description = 'Fetch upcoming matches from BallDontLie API starting from today';

    public function handle(BallDontLieService $service)
    {
        $this->info('Starting BallDontLie sync for upcoming games...');
        
        $today = now()->format('Y-m-d');
        $this->info("Fetching upcoming games starting from {$today}...");
        
        $games = $service->fetchUpcomingGames($today);
        
        if (empty($games)) {
            $this->info('No upcoming games found.');
            return;
        }

        $this->info('Found ' . count($games) . ' upcoming games. Saving to DB...');

        foreach ($games as $gameData) {
            $homeTeam = Team::firstOrCreate(
                ['external_id' => $gameData['home_team']['id']],
                [
                    'name' => $gameData['home_team']['full_name'],
                    'abbreviation' => $gameData['home_team']['abbreviation'],
                    'city' => $gameData['home_team']['city'],
                    'conference' => $gameData['home_team']['conference'],
                    'division' => $gameData['home_team']['division']
                ]
            );

            $awayTeam = Team::firstOrCreate(
                ['external_id' => $gameData['visitor_team']['id']],
                [
                    'name' => $gameData['visitor_team']['full_name'],
                    'abbreviation' => $gameData['visitor_team']['abbreviation'],
                    'city' => $gameData['visitor_team']['city'],
                    'conference' => $gameData['visitor_team']['conference'],
                    'division' => $gameData['visitor_team']['division']
                ]
            );

            Game::updateOrCreate(
                ['external_id' => $gameData['id']],
                [
                    'home_team_id' => $homeTeam->id,
                    'away_team_id' => $awayTeam->id,
                    'scheduled_at' => clone \Carbon\Carbon::parse($gameData['status'] ?? $gameData['date']),
                    'season' => $gameData['season'] ?? date('Y'),
                    'status' => 'scheduled',
                    'home_score' => 0,
                    'away_score' => 0,
                ]
            );
        }

        $this->info('Upcoming games synced successfully.');
    }
}
