<?php

namespace App\Models;

use App\Game\Engine;
use App\Game\Map;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Game extends Model
{
    use MassPrunable;

    protected $fillable = ['user_id', 'guest_token', 'status', 'state'];

    protected $hidden = ['guest_token'];

    /** Guest campaigns untouched for 30 days are deleted by model:prune. */
    public function prunable(): Builder
    {
        return static::query()->whereNull('user_id')->where('updated_at', '<', now()->subDays(30));
    }

    protected function casts(): array
    {
        return ['state' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Campaigns started on a board that has since been replaced cannot be played. */
    public function isLegacy(): bool
    {
        return ($this->state['map'] ?? null) !== Map::ID;
    }

    public function engine(): Engine
    {
        return new Engine($this->state);
    }

    public function syncFrom(Engine $engine): void
    {
        $winner = $engine->state['winner'];
        $this->state = $engine->state;
        $this->status = $winner === null ? 'active' : ($winner === 0 ? 'won' : 'lost');
        $this->save();
    }
}
