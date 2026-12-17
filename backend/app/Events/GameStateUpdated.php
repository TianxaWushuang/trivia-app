<?php

namespace App\Events;

use App\Models\Game;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class GameStateUpdated implements ShouldBroadcastNow, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Game $game,
        public string $type,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('game.'.$this->game->room_code),
        ];
    }

    public function broadcastAs(): string
    {
        return 'game.state.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'type' => $this->type,
            'game' => [
                'id' => $this->game->id,
                'state_version' => (int) $this->game->state_version,
                'room_code' => $this->game->room_code,
                'status' => (int) $this->game->status,
                'current_round_id' => $this->game->current_round_id,
                'current_question_id' => $this->game->current_question_id,
                'buzzer_open' => (bool) $this->game->buzzer_open,
                'buzzed_player_id' => $this->game->buzzed_player_id,
            ],
        ];
    }
}
