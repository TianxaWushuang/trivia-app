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
        Schema::table('games', function (Blueprint $table): void {
            $table->unsignedBigInteger('state_version')->default(0);
        });

        Schema::table('game_players', function (Blueprint $table): void {
            $table->bigInteger('score')->default(0)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('game_players', function (Blueprint $table): void {
            $table->integer('score')->default(0)->change();
        });

        Schema::table('games', function (Blueprint $table): void {
            $table->dropColumn('state_version');
        });
    }
};
