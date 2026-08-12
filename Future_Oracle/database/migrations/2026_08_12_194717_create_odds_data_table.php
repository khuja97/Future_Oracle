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
        Schema::create('odds_data', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->foreignId('source_id')->constrained('sources');
            $table->string('bookmaker_name');
            $table->decimal('total_line', 8, 2);
            $table->decimal('over_odds', 8, 2);
            $table->decimal('under_odds', 8, 2);
            $table->boolean('is_main_line')->default(false);
            $table->timestamp('fetched_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('odds_data');
    }
};
