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
        Schema::create('game_question_attempts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('game_id');
            $table->unsignedBigInteger('question_id');
            $table->unsignedBigInteger('player_id');
            $table->string('outcome', 16)->default('pending');
            $table->bigInteger('points_awarded')->default(0);
            $table->foreign('game_id')->references('id')->on('games')->cascadeOnDelete();
            $table->foreign('question_id')->references('id')->on('questions')->cascadeOnDelete();
            $table->foreign('player_id')->references('id')->on('players')->cascadeOnDelete();
            $table->unique(['game_id', 'question_id', 'player_id']);
            $table->index(['game_id', 'question_id', 'outcome']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('game_question_attempts');
    }
};
