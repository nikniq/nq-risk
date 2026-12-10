<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Support\GameAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Table talk for multiplayer campaigns: seated players only. */
class ChatController extends Controller
{
    public function index(Request $request, Game $game): JsonResponse
    {
        abort_unless($game->isMultiplayer() && (new GameAccess($request))->seat($game) !== null, 404);
        $after = max(0, (int) $request->query('after'));

        $messages = $game->messages()->where('id', '>', $after)->latest('id')->limit(50)->get()->reverse()->values();

        return response()->json(['messages' => $messages->map->toPayload()]);
    }

    public function store(Request $request, Game $game): JsonResponse
    {
        $seat = (new GameAccess($request))->seat($game);
        abort_unless($game->isMultiplayer() && $seat !== null, 404);
        $data = $request->validate(['body' => ['required', 'string', 'max:300']]);
        $body = trim(preg_replace('/\s+/u', ' ', $data['body']));
        abort_if($body === '', 422);

        $name = $game->state['players'][$seat]['name'] ?? $game->players->firstWhere('seat', $seat)?->name ?? 'Commander';
        $message = $game->messages()->create(['seat' => $seat, 'name' => $name, 'body' => $body]);

        return response()->json(['message' => $message->toPayload()], 201);
    }
}
