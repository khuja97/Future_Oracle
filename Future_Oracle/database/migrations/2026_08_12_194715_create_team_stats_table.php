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
        Schema::create('team_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->integer('season');
            $table->decimal('ortg', 8, 2);
            $table->decimal('drtg', 8, 2);
            $table->decimal('pace', 8, 2);
            $table->decimal('avg_points_scored', 8, 2);
            $table->decimal('avg_points_allowed', 8, 2);
            $table->decimal('avg_total', 8, 2);
            $table->decimal('last5_avg_total', 8, 2);
            $table->decimal('stddev_total', 8, 2);
            $table->integer('games_played');
            $table->timestamp('computed_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('team_stats');
    }
};
