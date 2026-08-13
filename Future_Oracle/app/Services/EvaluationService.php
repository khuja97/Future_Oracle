<?php

namespace App\Services;

use App\Models\Prediction;
use App\Models\Game;

class EvaluationService
{
    /**
     * Оценивает все прогнозы для завершенных матчей, которые еще не были оценены.
     * Возвращает статистику по текущему запуску.
     */
    public function evaluatePendingPredictions(): array
    {
        // Находим все завершенные матчи, у которых есть неоцененный прогноз
        $games = Game::with('prediction')
            ->where('status', 'final')
            ->whereHas('prediction', function ($query) {
                $query->whereNull('evaluated_at');
            })
            ->get();

        $results = [
            'evaluated' => 0,
            'correct' => 0,
            'wrong' => 0,
            'pushes' => 0, // возвраты (тотал совпал с линией ровно)
        ];

        foreach ($games as $game) {
            // Защита от отсутствующих данных счета
            if ($game->home_score === null || $game->away_score === null || !$game->prediction) {
                continue;
            }

            $prediction = $game->prediction;
            $actualTotal = $game->home_score + $game->away_score;
            $mainLine = (float) $prediction->main_line;
            
            $wasCorrect = null;

            // Логика определения успешности
            if ($actualTotal > $mainLine) {
                $wasCorrect = ($prediction->direction === 'over');
            } elseif ($actualTotal < $mainLine) {
                $wasCorrect = ($prediction->direction === 'under');
            } else {
                // Push (возврат) - матч завершился ровно в предложенную букмекером линию
                // was_correct оставляем null, так как это не победа и не поражение.
                $wasCorrect = null; 
            }

            // Простейший первичный анализ ошибки (для дашборда)
            $errorAnalysis = null;
            if ($wasCorrect === false) {
                $errorAnalysis = $this->analyzeError($prediction, $actualTotal);
            }

            // Обновляем запись прогноза в БД
            $prediction->update([
                'actual_total' => $actualTotal,
                'was_correct' => $wasCorrect,
                'dataset_ready' => true, // Прогноз готов для ML-датасета!
                'error_analysis' => $errorAnalysis,
                'evaluated_at' => now(),
            ]);

            // Собираем стату для возврата из метода
            $results['evaluated']++;
            if ($wasCorrect === true) {
                $results['correct']++;
            } elseif ($wasCorrect === false) {
                $results['wrong']++;
            } else {
                $results['pushes']++;
            }
        }

        return $results;
    }

    /**
     * Базовый анализ ошибки (выявляет причину промаха алгоритма).
     */
    protected function analyzeError(Prediction $prediction, int $actualTotal): array
    {
        $predictedTotal = (float) $prediction->predicted_total;
        $diff = abs($predictedTotal - $actualTotal);
        $reason = 'unknown';

        if ($diff > 15) {
            $reason = 'huge_variance'; // Случился дикий аномальный матч
        } elseif ($diff <= 3) {
            $reason = 'bad_luck'; // Алгоритм был точен, но не повезло в 1-2 броска
        } else {
            $reason = 'algorithmic_error'; // Алгоритм ошибся в расчетах темпа/рейтингов
        }

        return [
            'predicted' => $predictedTotal,
            'actual' => $actualTotal,
            'difference' => round($diff, 2),
            'primary_reason' => $reason
        ];
    }
}
