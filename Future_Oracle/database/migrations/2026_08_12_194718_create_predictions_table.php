<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->enum('direction', ['over', 'under']);
            $table->decimal('predicted_total', 8, 2);
            $table->decimal('main_line', 8, 2);
            $table->decimal('confidence', 5, 2);
            $table->enum('risk_level', ['low', 'medium', 'high']);
            $table->integer('risk_score');
            $table->json('risk_reasons')->nullable();
            $table->json('arguments_for')->nullable();
            $table->json('arguments_against')->nullable();
            $table->json('factor_scores')->nullable();
            $table->json('filtered_lines')->nullable();
            $table->integer('actual_total')->nullable();
            $table->boolean('was_correct')->nullable();
            $table->boolean('dataset_ready')->default(false);
            $table->json('error_analysis')->nullable();
            $table->timestamp('evaluated_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('predictions');
    }
};
