<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use App\Models\RawApiData;
use App\Models\Source;

class BallDontLieService
{
    protected string $baseUrl;
    protected string $apiKey;
    protected Source $source;

    public function __construct()
    {
        $this->baseUrl = config('services.balldontlie.base_url', 'https://api.balldontlie.io/v1');
        $this->apiKey = config('services.balldontlie.key', '');
        
        // Кэшируем или находим источник в БД
        $this->source = Source::firstOrCreate(
            ['name' => 'balldontlie'], 
            ['type' => 'api', 'base_url' => $this->baseUrl]
        );
    }

    /**
     * Получить матчи за определенную дату (формат YYYY-MM-DD)
     */
    public function fetchGames(string $date)
    {
        $response = Http::withHeader('Authorization', $this->apiKey)
            ->get("{$this->baseUrl}/games", [
                'dates[]' => $date
            ]);

        $this->logRawData('/games', ['dates[]' => $date], $response->json());
        
        return $response->json('data');
    }

    /**
     * Получить статистику всех игроков за конкретный матч (Box Score)
     */
    public function fetchStats(int $gameId)
    {
        $response = Http::withHeader('Authorization', $this->apiKey)
            ->get("{$this->baseUrl}/stats", [
                'game_ids[]' => $gameId,
                'per_page' => 100 // Чтобы поместились все игроки обеих команд
            ]);

        $this->logRawData('/stats', ['game_ids[]' => $gameId], $response->json());
        
        return $response->json('data');
    }

    protected function logRawData(string $endpoint, array $params, ?array $response)
    {
        RawApiData::create([
            'source_id' => $this->source->id,
            'endpoint' => $endpoint,
            'request_params' => $params,
            'response_json' => $response ?? [],
            'data_type' => 'json',
            'fetched_at' => now(),
        ]);
    }
}
