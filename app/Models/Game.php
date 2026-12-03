<?php

namespace App\Models;

use App\Game\Engine;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Game extends Model
{
    protected $fillable = ['user_id', 'status', 'state'];

    protected function casts(): array
    {
        return ['state' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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
