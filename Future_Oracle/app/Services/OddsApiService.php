<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use App\Models\RawApiData;
use App\Models\Source;

class OddsApiService
{
    protected string $baseUrl;
    protected string $apiKey;
    protected Source $source;

    public function __construct()
    {
        $this->baseUrl = config('services.oddsapi.base_url', 'https://api.the-odds-api.com/v4');
        $this->apiKey = config('services.oddsapi.key', '');
        $this->source = Source::firstOrCreate(
            ['name' => 'oddsapi'], 
            ['type' => 'api', 'base_url' => $this->baseUrl]
        );
    }

    /**
     * Получить линии тоталов (Over/Under) для всех предстоящих матчей NBA
     */
    public function fetchNbaTotals()
    {
        $params = [
            'apiKey' => $this->apiKey,
            'regions' => 'us,eu', // Берем несколько регионов букмекеров для надежности
            'markets' => 'totals', // Только тоталы
            'oddsFormat' => 'decimal', // Европейский формат (1.90)
        ];

        $response = Http::get("{$this->baseUrl}/sports/basketball_nba/odds", $params);

        // Логируем запрос (без API ключа в логах)
        $logParams = collect($params)->except('apiKey')->toArray();
        $this->logRawData('/sports/basketball_nba/odds', $logParams, $response->json());
        
        return $response->json();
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
