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
        Schema::table('game_histories', function (Blueprint $table) {
            $table->unsignedBigInteger('game_id')->nullable()->after('id');
            $table->foreign('game_id')->references('id')->on('games')->nullOnDelete();
            $table->unique('game_id');
            $table->unsignedBigInteger('winner_id')->nullable()->change();
        });

        Schema::table('player_histories', function (Blueprint $table) {
            $table->bigInteger('final_score')->default(0)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('game_histories', function (Blueprint $table) {
            $table->dropForeign('game_histories_game_id_foreign');
            $table->dropUnique('game_histories_game_id_unique');
            $table->dropColumn('game_id');
            $table->unsignedBigInteger('winner_id')->nullable(false)->change();
        });

        Schema::table('player_histories', function (Blueprint $table) {
            $table->integer('final_score')->default(0)->change();
        });
    }
};
