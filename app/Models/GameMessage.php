<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GameMessage extends Model
{
    protected $fillable = ['game_id', 'seat', 'name', 'body'];

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    /** @return array{id: int, seat: int, name: string, body: string, at: string} */
    public function toPayload(): array
    {
        return ['id' => $this->id, 'seat' => $this->seat, 'name' => $this->name, 'body' => $this->body, 'at' => $this->created_at->format('H:i')];
    }
}
