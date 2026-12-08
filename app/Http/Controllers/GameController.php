<?php

namespace App\Http\Controllers;

use App\Game\Engine;
use App\Game\GameRuleException;
use App\Game\Map;
use App\Models\Game;
use App\Support\GuestPlayer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GameController extends Controller
{
    public function index(Request $request): View
    {
        return view('game.index', [
            'games' => $this->ownedGames($request)->latest('updated_at')->limit(20)->get(),
            'maps' => Map::all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'opponents' => ['required', 'integer', 'between:1,4'],
            'difficulty' => ['nullable', Rule::in(Engine::DIFFICULTIES)],
            'map' => ['nullable', Rule::in(Map::available())],
        ]);

        $user = $request->user();
        $engine = Engine::newGame($user?->name ?? 'You', (int) $data['opponents'], difficulty: $data['difficulty'] ?? 'normal', map: $data['map'] ?? Map::DEFAULT);
        $engine->runAi();

        $game = new Game($user
            ? ['user_id' => $user->id]
            : ['guest_token' => GuestPlayer::token($request->session())]);
        $game->syncFrom($engine);

        return redirect()->route('games.show', $game);
    }

    public function show(Request $request, Game $game): View|RedirectResponse
    {
        $this->authorizeGame($request, $game);
        if ($game->isLegacy()) {
            return redirect()->route('game')->withErrors(['game' => "Campaign #{$game->id} was played on the old map and can't be continued. You can delete it from the lobby."]);
        }
        $engine = $game->engine();

        return view('game.show', [
            'game' => $game,
            'engine' => $engine,
            'state' => $engine->state,
            'map' => $engine->map,
            'board' => $this->boardData($engine),
        ]);
    }

    public function act(Request $request, Game $game): RedirectResponse
    {
        $this->authorizeGame($request, $game);
        abort_if($game->isLegacy(), 410);
        $ids = $game->engine()->map->ids();
        $territory = ['nullable', 'string', Rule::in($ids)];

        $data = $request->validate([
            'action' => ['required', Rule::in(['place', 'place_many', 'trade', 'trade_auto', 'attack', 'occupy', 'end_attack', 'fortify', 'end_turn'])],
            'territory' => $territory,
            'from' => $territory,
            'to' => $territory,
            'count' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'dice' => ['nullable', 'integer', 'between:1,3'],
            'blitz' => ['nullable', 'boolean'],
            'placements' => ['nullable', 'array', 'max:'.count($ids)],
            'placements.*' => ['integer', 'min:0', 'max:1000'],
            'cards' => ['nullable', 'array', 'size:3'],
            'cards.*' => ['integer', 'min:0'],
        ]);

        try {
            DB::transaction(function () use ($game, $data) {
                $game = Game::query()->lockForUpdate()->findOrFail($game->id);
                $engine = $game->engine();

                if (! $engine->isHumanTurn()) {
                    throw new GameRuleException('It is not your turn.');
                }

                match ($data['action']) {
                    'place' => $engine->place($data['territory'] ?? '', (int) ($data['count'] ?? 0)),
                    'place_many' => $engine->placeMany($data['placements'] ?? []),
                    'trade' => $engine->trade($data['cards'] ?? []),
                    'trade_auto' => $engine->tradeAny(),
                    'attack' => $engine->attack($data['from'] ?? '', $data['to'] ?? '', (int) ($data['dice'] ?? 3), (bool) ($data['blitz'] ?? false)),
                    'occupy' => $engine->occupy((int) ($data['count'] ?? 0)),
                    'end_attack' => $engine->endAttack(),
                    'fortify' => $engine->fortify($data['from'] ?? '', $data['to'] ?? '', (int) ($data['count'] ?? 0)),
                    'end_turn' => $engine->endTurn(),
                };

                $engine->runAi();
                $game->syncFrom($engine);
            });
        } catch (GameRuleException $e) {
            return back()->withErrors(['game' => $e->getMessage()])->withInput();
        }

        // Keep the player's source/target selected so repeated attacks are one click.
        return redirect()->route('games.show', $game)->with('selection', [
            'from' => $data['from'] ?? null,
            'to' => $data['to'] ?? null,
        ]);
    }

    public function destroy(Request $request, Game $game): RedirectResponse
    {
        $this->authorizeGame($request, $game);
        $game->delete();

        return redirect()->route('game')->with('status', 'Campaign abandoned.');
    }

    /** Data the board script needs to offer only legal targets. */
    private function boardData(Engine $engine): array
    {
        $connected = [];
        foreach ($engine->territoriesOf(0) as $t) {
            $connected[$t] = $engine->connected($t);
        }

        return [
            'phase' => $engine->state['phase'],
            'owners' => $engine->state['owners'],
            'adjacency' => $engine->map->adjacency(),
            'connected' => $connected,
            'armies' => $engine->state['armies'],
            'reserve' => $engine->state['reserve'],
            'names' => array_map(fn ($t) => $t['name'], $engine->map->territories),
            'lastBattle' => $engine->state['last_roll'] ? [$engine->state['last_roll']['from'], $engine->state['last_roll']['to']] : null,
            'selection' => session('selection'),
        ];
    }

    private function ownedGames(Request $request): Builder
    {
        return $request->user()
            ? Game::query()->where('user_id', $request->user()->id)
            : Game::query()->whereNull('user_id')->where('guest_token', GuestPlayer::token($request->session()));
    }

    private function authorizeGame(Request $request, Game $game): void
    {
        $owns = $request->user()
            ? $game->user_id === $request->user()->id
            : $game->user_id === null && $game->guest_token !== null
                && hash_equals($game->guest_token, (string) $request->session()->get(GuestPlayer::SESSION_KEY));

        abort_unless($owns, 404);
    }
}
