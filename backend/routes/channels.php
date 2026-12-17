<?php

use App\Models\Game;
use App\Models\GamePlayer;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function (mixed $principal, string $id): bool {
    return $principal instanceof User && (int) $principal->id === (int) $id;
});

Broadcast::channel('game.{roomCode}', function (mixed $principal, string $roomCode): bool {
    $game = Game::query()
        ->where('room_code', $roomCode)
        ->where('status', 1)
        ->first();

    if ($game === null) {
        return false;
    }

    if ($principal instanceof User) {
        return (int) $game->host_id === (int) $principal->getAuthIdentifier();
    }

    return $principal instanceof GamePlayer
        && (int) $principal->game_id === (int) $game->id
        && (int) $principal->status === 1
        && (int) $principal->player?->status === 1;
});
