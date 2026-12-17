<?php

namespace App\Http\Middleware;

use App\Models\GamePlayer;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateGameParticipant
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $authenticatedUser = $request->user('sanctum');

        if ($authenticatedUser !== null) {
            if ((int) $authenticatedUser->status !== 1) {
                abort(403, __('messages.account_inactive'));
            }

            $request->setUserResolver(fn (?string $guard = null) => $guard === null || $guard === 'sanctum'
                ? $authenticatedUser
                : null);

            return $next($request);
        }

        $tokenHash = GamePlayer::hashAccessToken($request->header('X-Game-Player-Token'));
        $roomCode = $this->roomCode($request);

        if ($tokenHash === null || $roomCode === null) {
            abort(401, __('messages.game.player_authentication_required'));
        }

        $gamePlayer = GamePlayer::query()
            ->with(['game', 'player'])
            ->where('status', 1)
            ->where('access_token_hash', $tokenHash)
            ->whereHas('game', fn (Builder $query) => $query
                ->where('room_code', $roomCode)
                ->where('status', 1))
            ->whereHas('player', fn (Builder $query) => $query->where('status', 1))
            ->first();

        if ($gamePlayer === null) {
            abort(401, __('messages.game.player_token_invalid'));
        }

        $request->attributes->set('game_player', $gamePlayer);
        $request->setUserResolver(fn (?string $guard = null) => $guard === null ? $gamePlayer : null);

        return $next($request);
    }

    private function roomCode(Request $request): ?string
    {
        $routeRoomCode = $request->route('roomCode');

        if (is_string($routeRoomCode)) {
            return $routeRoomCode;
        }

        $channelName = $request->input('channel_name');

        if (! is_string($channelName) || preg_match('/^private-game\.([A-Z0-9]{10})$/D', $channelName, $matches) !== 1) {
            return null;
        }

        return $matches[1];
    }
}
