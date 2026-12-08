<?php

namespace App\Support;

use App\Models\Game;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Who the current visitor is in relation to a game: host, seated player, or nobody. */
class GameAccess
{
    public function __construct(private Request $request) {}

    public function userId(): ?int
    {
        return $this->request->user()?->id;
    }

    /** Guest token, created on demand only when $create is true. */
    public function guestToken(bool $create = false): ?string
    {
        if ($this->userId()) {
            return null;
        }

        return $create
            ? GuestPlayer::token($this->request->session())
            : $this->request->session()->get(GuestPlayer::SESSION_KEY);
    }

    public function isHost(Game $game): bool
    {
        if ($uid = $this->userId()) {
            return $game->user_id === $uid;
        }
        $token = $this->guestToken();

        return $token !== null && $game->user_id === null && $game->guest_token !== null && hash_equals($game->guest_token, $token);
    }

    /** The visitor's seat in the game, or null if they are not playing in it. */
    public function seat(Game $game): ?int
    {
        if (! $game->isMultiplayer()) {
            return $this->isHost($game) ? 0 : null;
        }

        $uid = $this->userId();
        $token = $this->guestToken();
        if (! $uid && ! $token) {
            return null;
        }

        return $game->players
            ->first(fn ($p) => $uid ? $p->user_id === $uid : ($p->guest_token !== null && hash_equals($p->guest_token, $token)))
            ?->seat;
    }

    public function canView(Game $game): bool
    {
        return $this->isHost($game) || $this->seat($game) !== null;
    }

    /** Games the visitor hosts or has a seat in. */
    public function games(): Builder
    {
        $uid = $this->userId();
        $token = $this->guestToken(create: true);

        return Game::query()->where(function (Builder $q) use ($uid, $token) {
            $uid
                ? $q->where('user_id', $uid)->orWhereHas('players', fn ($p) => $p->where('user_id', $uid))
                : $q->where(fn ($q) => $q->whereNull('user_id')->where('guest_token', $token))
                    ->orWhereHas('players', fn ($p) => $p->whereNull('user_id')->where('guest_token', $token));
        });
    }
}
