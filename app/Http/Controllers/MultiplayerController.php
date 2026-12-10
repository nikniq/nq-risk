<?php

namespace App\Http\Controllers;

use App\Game\Engine;
use App\Game\GameRuleException;
use App\Game\Map;
use App\Models\Game;
use App\Models\GamePlayer;
use App\Support\GameAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MultiplayerController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'map' => ['required', Rule::in(Map::available())],
            'difficulty' => ['nullable', Rule::in(Engine::DIFFICULTIES)],
            'seats' => ['required', 'integer', 'between:2,5'],
            'ai' => ['required', 'integer', 'between:0,3'],
            'turn_minutes' => ['nullable', 'integer', Rule::in([0, 2, 5, 10, 30, 1440])],
            'name' => [$request->user() ? 'nullable' : 'required', 'string', 'max:40'],
            'rules' => ['nullable', 'array'],
            'rules.*' => [Rule::in(Engine::RULES)],
        ]);
        if ($data['seats'] + $data['ai'] > 5) {
            return back()->withErrors(['ai' => 'A campaign holds at most 5 players in total.'])->withInput();
        }

        $access = new GameAccess($request);
        $game = DB::transaction(function () use ($data, $access, $request) {
            $game = Game::create([
                'user_id' => $access->userId(),
                'guest_token' => $access->guestToken(create: true),
                'mode' => 'multi',
                'invite_code' => Game::newInviteCode(),
                'status' => 'waiting',
                'settings' => [
                    'map' => $data['map'],
                    'difficulty' => $data['difficulty'] ?? 'normal',
                    'seats' => (int) $data['seats'],
                    'ai' => (int) $data['ai'],
                    'turn_minutes' => (int) ($data['turn_minutes'] ?? 0),
                    'rules' => array_values(array_unique($data['rules'] ?? [])),
                ],
            ]);
            $game->players()->create([
                'seat' => 0,
                'user_id' => $access->userId(),
                'guest_token' => $access->guestToken(),
                'name' => $request->user()?->name ?? $data['name'],
            ]);

            return $game;
        });

        return redirect()->route('games.show', $game);
    }

    public function showJoin(Request $request, string $code): View|RedirectResponse
    {
        $game = Game::query()->where('invite_code', $code)->firstOrFail();
        if ((new GameAccess($request))->seat($game) !== null) {
            return redirect()->route('games.show', $game);
        }

        return view('game.join', ['game' => $game, 'host' => $game->players->first()]);
    }

    public function join(Request $request, string $code): RedirectResponse
    {
        $data = $request->validate([
            'name' => [$request->user() ? 'nullable' : 'required', 'string', 'max:40'],
            'rules' => ['nullable', 'array'],
            'rules.*' => [Rule::in(Engine::RULES)],
        ]);
        $access = new GameAccess($request);

        try {
            $game = DB::transaction(function () use ($code, $access, $request, $data) {
                $game = Game::query()->where('invite_code', $code)->lockForUpdate()->firstOrFail();
                if ($access->seat($game) !== null) {
                    return $game;
                }
                if (! $game->isWaiting()) {
                    throw new GameRuleException('This campaign has already started.');
                }
                if ($game->players->count() >= $game->settings['seats']) {
                    throw new GameRuleException('This campaign is full.');
                }

                $game->players()->create([
                    'seat' => $game->players->max('seat') + 1,
                    'user_id' => $access->userId(),
                    'guest_token' => $access->guestToken(create: true),
                    'name' => $request->user()?->name ?? $data['name'],
                ]);
                $game->touchVersion();

                return $game;
            });
        } catch (GameRuleException $e) {
            return back()->withErrors(['game' => $e->getMessage()]);
        }

        return redirect()->route('games.show', $game);
    }

    public function start(Request $request, Game $game): RedirectResponse
    {
        abort_unless((new GameAccess($request))->isHost($game), 404);

        try {
            DB::transaction(function () use ($game) {
                $game = Game::query()->lockForUpdate()->findOrFail($game->id);
                if (! $game->isWaiting()) {
                    throw new GameRuleException('This campaign has already started.');
                }
                $players = $game->players()->get();
                if ($players->count() < 2) {
                    throw new GameRuleException('Wait for at least one more player to join.');
                }

                // Close any gaps left by players who left, then deal the board.
                $players->values()->each(fn (GamePlayer $p, int $i) => $p->update(['seat' => $i + 100]));
                $players->values()->each(fn (GamePlayer $p, int $i) => $p->update(['seat' => $i]));

                $s = $game->settings;
                $engine = Engine::newGame($players->pluck('name')->all(), $s['ai'], difficulty: $s['difficulty'], map: $s['map'], rules: $s['rules'] ?? []);
                $engine->runAi();
                $game->syncFrom($engine);
            });
        } catch (GameRuleException $e) {
            return back()->withErrors(['game' => $e->getMessage()]);
        }

        return redirect()->route('games.show', $game);
    }

    /** A non-host leaves: their seat is freed (waiting) or handed to the AI (in play). */
    public function leave(Request $request, Game $game): RedirectResponse
    {
        $access = new GameAccess($request);
        $seat = $access->seat($game);
        abort_if($seat === null || $access->isHost($game), 404);

        DB::transaction(function () use ($game, $seat) {
            $game = Game::query()->lockForUpdate()->findOrFail($game->id);
            if (! $game->isWaiting() && $game->status === 'active') {
                $engine = $game->engine();
                $engine->makeAi($seat);
                $engine->runAi();
                $game->syncFrom($engine);
            } else {
                $game->touchVersion();
            }
            $game->players()->where('seat', $seat)->delete();
        });

        return redirect()->route('game')->with('status', 'You left the campaign.');
    }

    /** Once a turn runs past the time limit, any seated player can have the AI play it. */
    public function skip(Request $request, Game $game): RedirectResponse
    {
        $seat = (new GameAccess($request))->seat($game);
        abort_if($seat === null || ! $game->isMultiplayer(), 404);

        try {
            DB::transaction(function () use ($game) {
                $game = Game::query()->lockForUpdate()->findOrFail($game->id);
                $limit = (int) ($game->settings['turn_minutes'] ?? 0);
                if ($game->status !== 'active' || $limit === 0) {
                    throw new GameRuleException('This campaign has no turn limit.');
                }
                if (time() - ($game->state['turn_started_at'] ?? time()) < $limit * 60) {
                    throw new GameRuleException('The current player still has time left.');
                }
                $engine = $game->engine();
                $engine->autoplayTurn();
                $engine->runAi();
                $game->syncFrom($engine);
            });
        } catch (GameRuleException $e) {
            return back()->withErrors(['game' => $e->getMessage()]);
        }

        return redirect()->route('games.show', $game);
    }

    /** The host hands an absent player's seat to the AI so the game can go on. */
    public function replaceWithAi(Request $request, Game $game, int $seat): RedirectResponse
    {
        abort_unless((new GameAccess($request))->isHost($game), 404);

        try {
            DB::transaction(function () use ($game, $seat) {
                $game = Game::query()->lockForUpdate()->findOrFail($game->id);
                if ($game->status !== 'active' || $seat === 0) {
                    throw new GameRuleException('That seat cannot be handed to the AI.');
                }
                $engine = $game->engine();
                $engine->makeAi($seat);
                $engine->runAi();
                $game->syncFrom($engine);
                $game->players()->where('seat', $seat)->delete();
            });
        } catch (GameRuleException $e) {
            return back()->withErrors(['game' => $e->getMessage()]);
        }

        return redirect()->route('games.show', $game);
    }
}
