<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('game_players', function (Blueprint $table): void {
            $table->char('access_token_hash', 64)->nullable();
            $table->unique('access_token_hash');
            $table->unique(['game_id', 'player_id']);
            $table->index(['game_id', 'status']);
        });

        Schema::table('game_question_states', function (Blueprint $table): void {
            $table->unique(['game_id', 'question_id']);
        });

        Schema::table('players', function (Blueprint $table): void {
            $table->unique('name');
            $table->unique('code');
        });

        Schema::table('quizzs', function (Blueprint $table): void {
            $table->unique('title');
        });

        Schema::table('rounds', function (Blueprint $table): void {
            $table->unique(['quizz_id', 'order']);
        });

        Schema::table('themes', function (Blueprint $table): void {
            $table->unique(['round_id', 'title']);
        });

        Schema::table('questions', function (Blueprint $table): void {
            $table->unique(['theme_id', 'points']);
        });

        Schema::table('answers', function (Blueprint $table): void {
            $table->index('question_id');
        });
    }

    public function down(): void
    {
        Schema::table('game_question_states', function (Blueprint $table): void {
            $table->dropUnique(['game_id', 'question_id']);
        });

        Schema::table('game_players', function (Blueprint $table): void {
            $table->dropIndex(['game_id', 'status']);
            $table->dropUnique(['game_id', 'player_id']);
            $table->dropUnique(['access_token_hash']);
            $table->dropColumn('access_token_hash');
        });

        Schema::table('answers', function (Blueprint $table): void {
            $table->dropIndex(['question_id']);
        });

        Schema::table('questions', function (Blueprint $table): void {
            $table->dropUnique(['theme_id', 'points']);
        });

        Schema::table('themes', function (Blueprint $table): void {
            $table->dropUnique(['round_id', 'title']);
        });

        Schema::table('rounds', function (Blueprint $table): void {
            $table->dropUnique(['quizz_id', 'order']);
        });

        Schema::table('quizzs', function (Blueprint $table): void {
            $table->dropUnique(['title']);
        });

        Schema::table('players', function (Blueprint $table): void {
            $table->dropUnique(['name']);
            $table->dropUnique(['code']);
        });

    }
};
