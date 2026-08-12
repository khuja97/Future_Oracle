<?php

namespace App\Services;

use App\Models\TeamStat;
use App\Models\PlayerImpact;

class PredictionEngine
{
    // Средний темп по лиге (в будущем можно будет вытягивать из БД)
    const LEAGUE_PACE = 100.0; 

    /**
     * Основной метод генерации прогноза.
     * 
     * @param TeamStat $homeStat Статистика домашней команды
     * @param TeamStat $awayStat Статистика гостевой команды
     * @param float $mainLine Основная линия тотала от букмекера
     * @return array Массив с итоговым прогнозом и деталями расчетов (factor_scores)
     */
    public function generatePrediction(TeamStat $homeStat, TeamStat $awayStat, float $mainLine): array
    {
        $factorScores = [];

        // 1 & 2. Подтягиваем травмированных игроков и корректируем рейтинги
        $homeInjuries = $this->getInjuredPlayers($homeStat->team_id, $homeStat->season);
        $awayInjuries = $this->getInjuredPlayers($awayStat->team_id, $awayStat->season);

        $homeAdjusted = $this->adjustRatingsForInjuries($homeStat, $homeInjuries);
        $awayAdjusted = $this->adjustRatingsForInjuries($awayStat, $awayInjuries);
        
        $factorScores['injury_adjustment'] = [
            'home_kt_sum' => $homeAdjusted['kt_sum'],
            'away_kt_sum' => $awayAdjusted['kt_sum'],
        ];

        // 3. Расчет темпа матча
        $matchPace = ($homeStat->pace * $awayStat->pace) / self::LEAGUE_PACE;
        $factorScores['match_pace'] = round($matchPace, 2);

        // 4. Очки за владение (PPP)
        $homePPP = ($homeAdjusted['ortg'] + $awayAdjusted['drtg']) / 200;
        $awayPPP = ($awayAdjusted['ortg'] + $homeAdjusted['drtg']) / 200;
        
        $factorScores['ppp'] = ['home' => round($homePPP, 3), 'away' => round($awayPPP, 3)];

        // 5. Базовые тоталы
        $homeBaseTotal = $matchPace * $homePPP;
        $awayBaseTotal = $matchPace * $awayPPP;
        $matchTotal = $homeBaseTotal + $awayBaseTotal;

        // 6. Корректировка на текущую форму (последние 5 матчей)
        $homeFormAdj = ($homeStat->last5_avg_total - $homeStat->avg_total) / 2;
        $awayFormAdj = ($awayStat->last5_avg_total - $awayStat->avg_total) / 2;

        $finalTotal = round($matchTotal + $homeFormAdj + $awayFormAdj, 2);
        
        $factorScores['base_totals'] = ['home' => round($homeBaseTotal, 2), 'away' => round($awayBaseTotal, 2)];
        $factorScores['form_adjustment'] = ['home' => round($homeFormAdj, 2), 'away' => round($awayFormAdj, 2)];
        $factorScores['final_total'] = $finalTotal;

        // Расчет Confidence (Уверенность через z-score)
        $diff = abs($finalTotal - $mainLine);
        $avgStdDev = ($homeStat->stddev_total + $awayStat->stddev_total) / 2;
        $avgStdDev = $avgStdDev > 0 ? $avgStdDev : 13; // Защита на случай пустых данных (13 - среднее по NBA)

        $confidence = min(($diff / $avgStdDev) * 50, 95);

        // Оценка Риска (Risk Score 0-100)
        $riskData = $this->calculateRiskScore(
            $diff, 
            $homeAdjusted['kt_sum'] + $awayAdjusted['kt_sum'], 
            min($homeStat->games_played, $awayStat->games_played), 
            $avgStdDev
        );

        return [
            'predicted_total' => $finalTotal,
            'direction' => $finalTotal > $mainLine ? 'over' : 'under',
            'confidence' => round($confidence, 2),
            'risk_level' => $riskData['level'],
            'risk_score' => $riskData['score'],
            'risk_reasons' => $riskData['reasons'],
            'factor_scores' => $factorScores,
        ];
    }

    /**
     * Получает список травмированных игроков команды.
     */
    protected function getInjuredPlayers(int $teamId, int $season)
    {
        // Подгружаем отношения (with player), чтобы знать MPG игрока
        return PlayerImpact::with('player')
            ->whereHas('player', function ($q) use ($teamId) {
                $q->where('team_id', $teamId);
            })
            ->where('is_injured', true)
            ->where('season', $season)
            ->get();
    }

    /**
     * Корректирует ORtg и DRtg с учетом влияния травмированных игроков (On/Off).
     */
    protected function adjustRatingsForInjuries(TeamStat $stat, $injuries): array
    {
        $ortg = $stat->ortg;
        $drtg = $stat->drtg;
        $ktSum = 0;

        foreach ($injuries as $injury) {
            $mpg = $injury->player->mpg ?? 0;
            $kt = $mpg / 48; // Коэффициент потерянного игрового времени
            $ktSum += $kt;
            
            // Если on_off_ortg положительный, значит с ним атака лучше. Без него ORtg падает.
            // Здесь предполагаем, что on_off метрика уже выражает потерю (дельта)
            $ortg += ($injury->on_off_ortg * $kt);
            $drtg += ($injury->on_off_drtg * $kt);
        }

        return [
            'ortg' => $ortg,
            'drtg' => $drtg,
            'kt_sum' => $ktSum,
        ];
    }

    /**
     * Оценка риска (от 0 до 100).
     */
    protected function calculateRiskScore(float $diff, float $ktSum, int $gamesPlayed, float $stdDev): array
    {
        $score = 0;
        $reasons = [];

        if ($diff < 3) {
            $score += 30;
            $reasons[] = 'Прогноз слишком близок к букмекерской линии (diff < 3)';
        }
        if ($ktSum > 1.0) {
            $score += 25;
            $reasons[] = 'Много травм у ключевых игроков (ΣK_t > 1.0)';
        }
        if ($gamesPlayed < 15) {
            $score += 20;
            $reasons[] = 'Малая выборка матчей в сезоне (played < 15)';
        }
        if ($stdDev > 15) {
            $score += 15;
            $reasons[] = 'Очень высокая нестабильность команд (StdDev > 15)';
        }

        // Определение итогового уровня риска
        if ($score >= 46) {
            $level = 'high';
        } elseif ($score >= 21 && $score <= 45) {
            $level = 'medium';
        } else { // от 0 до 20
            $level = 'low';
        }

        return [
            'score' => $score,
            'level' => $level,
            'reasons' => $reasons,
        ];
    }
}
