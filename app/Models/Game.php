<?php

namespace App\Models;

use App\Game\Engine;
use App\Game\Map;
use App\Notifications\YourTurn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class Game extends Model
{
    use MassPrunable;

    protected $fillable = ['user_id', 'guest_token', 'mode', 'invite_code', 'status', 'settings', 'state'];

    protected $hidden = ['guest_token'];

    /** Guest campaigns untouched for 30 days are deleted by model:prune. */
    public function prunable(): Builder
    {
        return static::query()->whereNull('user_id')->where('updated_at', '<', now()->subDays(30));
    }

    protected function casts(): array
    {
        return ['state' => 'array', 'settings' => 'array', 'version' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(GameMessage::class);
    }

    public function players(): HasMany
    {
        return $this->hasMany(GamePlayer::class)->orderBy('seat');
    }

    public function isMultiplayer(): bool
    {
        return $this->mode === 'multi';
    }

    public function isWaiting(): bool
    {
        return $this->status === 'waiting';
    }

    public static function newInviteCode(): string
    {
        do {
            $code = Str::upper(Str::random(8));
        } while (static::query()->where('invite_code', $code)->exists());

        return $code;
    }

    /** Campaigns on a board that no longer exists cannot be played. */
    public function isLegacy(): bool
    {
        return $this->state !== null && ! Map::has($this->state['map'] ?? Map::LEGACY);
    }

    public function engine(): Engine
    {
        return new Engine($this->state);
    }

    public function syncFrom(Engine $engine): void
    {
        $before = $this->state;
        $winner = $engine->state['winner'];
        $this->state = $engine->state;
        $this->status = match (true) {
            $this->isMultiplayer() => $winner === null && $engine->humansAlive() ? 'active' : 'finished',
            ! ($engine->state['players'][0]['alive'] ?? true) => 'lost',
            $winner === null => 'active',
            default => $winner === 0 ? 'won' : 'lost',
        };
        $this->touchVersion();
        $this->notifyTurn($before);
    }

    /**
     * Email the player whose turn it now is, in slow multiplayer games only
     * (no limit, or 30+ minutes), at most once per game every 10 minutes.
     * Sent after the response, so no queue worker is needed.
     */
    private function notifyTurn(?array $before): void
    {
        $state = $this->state;
        $limit = (int) ($this->settings['turn_minutes'] ?? 0);
        if (! $this->isMultiplayer() || $state['winner'] !== null || ($limit > 0 && $limit < 30)) {
            return;
        }
        $seat = $state['turn'];
        if ($before !== null && ($before['turn'] ?? null) === $seat && ($before['round'] ?? null) === $state['round']) {
            return;
        }
        if ($state['players'][$seat]['ai'] ?? true) {
            return;
        }

        $user = $this->players()->where('seat', $seat)->first()?->user;
        if (! $user || $user->id === auth()->id() || ! $user->notify_turns || ! $user->hasVerifiedEmail() || $user->isSuspended()
            || ! Cache::add("turn-mail:{$this->id}:{$user->id}", true, now()->addMinutes(10))) {
            return;
        }

        $mover = $before !== null ? ($before['players'][$before['turn']]['name'] ?? 'Your rival') : 'The host';
        $game = $this;
        dispatch(fn () => $user->notify(new YourTurn($game, $mover)))->afterResponse();
    }

    /** Bump the version that waiting browsers poll for, and save. */
    public function touchVersion(): void
    {
        $this->version = ($this->version ?? 0) + 1;
        $this->save();
    }
}
