<?php

namespace App\Support;

use App\Models\Game;
use App\Models\GamePlayer;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Str;

/** Identifies a signed-out player by a random token kept in their session. */
class GuestPlayer
{
    public const SESSION_KEY = 'guest_token';

    public static function token(Session $session): string
    {
        if (! $session->has(self::SESSION_KEY)) {
            $session->put(self::SESSION_KEY, Str::random(48));
        }

        return $session->get(self::SESSION_KEY);
    }

    /** Move this session's guest campaigns into the user's account. */
    public static function claim(Session $session, int $userId): int
    {
        $token = $session->get(self::SESSION_KEY);
        if (! $token) {
            return 0;
        }

        $claimed = Game::query()
            ->whereNull('user_id')
            ->where('guest_token', $token)
            ->update(['user_id' => $userId, 'guest_token' => null]);

        // Multiplayer seats too, unless the account already sits in that game.
        GamePlayer::query()->whereNull('user_id')->where('guest_token', $token)->get()
            ->each(function (GamePlayer $seat) use ($userId) {
                $taken = GamePlayer::query()->where('game_id', $seat->game_id)->where('user_id', $userId)->exists();
                $taken ?: $seat->update(['user_id' => $userId, 'guest_token' => null]);
            });

        $session->forget(self::SESSION_KEY);

        return $claimed;
    }
}
