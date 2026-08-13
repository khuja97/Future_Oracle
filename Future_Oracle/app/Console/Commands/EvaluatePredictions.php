<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\EvaluationService;

class EvaluatePredictions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'predictions:evaluate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Evaluate predictions for finished games';

    /**
     * Execute the console command.
     */
    public function handle(EvaluationService $service)
    {
        $this->info('Starting predictions evaluation...');
        
        $results = $service->evaluatePendingPredictions();

        $this->info("Evaluated: {$results['evaluated']}");
        $this->info("Correct: {$results['correct']}");
        $this->info("Wrong: {$results['wrong']}");
        $this->info("Pushes (Void): {$results['pushes']}");
        
        $this->info('Evaluation completed successfully.');
    }
}
