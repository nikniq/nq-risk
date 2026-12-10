<?php

namespace App\Http\Controllers;

use App\Game\DailyChallenge;
use App\Game\Engine;
use App\Game\GameRuleException;
use App\Game\Map;
use App\Models\Game;
use App\Support\GameAccess;
use App\Support\GuestPlayer;
use Illuminate\Http\JsonResponse;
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
            'games' => (new GameAccess($request))->games()->with('players')->latest('updated_at')->limit(20)->get(),
            'maps' => Map::all(),
            'daily' => DailyChallenge::today(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'opponents' => ['required', 'integer', 'between:1,4'],
            'difficulty' => ['nullable', Rule::in(Engine::DIFFICULTIES)],
            'map' => ['nullable', Rule::in(Map::available())],
            'rules' => ['nullable', 'array'],
            'rules.*' => [Rule::in(Engine::RULES)],
        ]);

        $user = $request->user();
        $engine = Engine::newGame($user?->name ?? 'You', (int) $data['opponents'], difficulty: $data['difficulty'] ?? 'normal', map: $data['map'] ?? Map::DEFAULT, rules: $data['rules'] ?? []);
        $engine->runAi();

        $game = new Game($user
            ? ['user_id' => $user->id]
            : ['guest_token' => GuestPlayer::token($request->session())]);
        $game->syncFrom($engine);

        return redirect()->route('games.show', $game);
    }

    public function daily(Request $request): RedirectResponse
    {
        $user = $request->user();
        $engine = DailyChallenge::today()->start($user?->name ?? 'You');
        $engine->runAi();

        $game = new Game($user
            ? ['user_id' => $user->id]
            : ['guest_token' => GuestPlayer::token($request->session())]);
        $game->syncFrom($engine);

        return redirect()->route('games.show', $game);
    }

    public function show(Request $request, Game $game): View|RedirectResponse
    {
        $access = new GameAccess($request);
        abort_unless($access->canView($game), 404);
        if ($game->isWaiting()) {
            return view('game.room', [
                'game' => $game,
                'isHost' => $access->isHost($game),
                'mySeat' => $access->seat($game),
                'maps' => Map::all(),
            ]);
        }
        if ($game->isLegacy()) {
            return redirect()->route('game')->withErrors(['game' => "Campaign #{$game->id} was played on the old map and can't be continued. You can delete it from the lobby."]);
        }
        $engine = $game->engine();
        $me = $access->seat($game);

        return view('game.show', [
            'game' => $game,
            'me' => $me,
            'isHost' => $access->isHost($game),
            'engine' => $engine,
            'state' => $engine->state,
            'map' => $engine->map,
            'board' => $this->boardData($engine, $me),
        ]);
    }

    public function act(Request $request, Game $game): RedirectResponse
    {
        $seat = (new GameAccess($request))->seat($game);
        abort_if($seat === null, 404);
        abort_if($game->isLegacy() || $game->isWaiting(), 410);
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
            DB::transaction(function () use ($game, $data, $seat) {
                $game = Game::query()->lockForUpdate()->findOrFail($game->id);
                $engine = $game->engine();

                if (! $engine->isHumanTurn() || $engine->current() !== $seat) {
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
        abort_unless((new GameAccess($request))->isHost($game), 404);
        $game->delete();

        return redirect()->route('game')->with('status', 'Campaign abandoned.');
    }

    /** Polled by open boards so they refresh when another player moves. */
    public function version(Request $request, Game $game): JsonResponse
    {
        abort_unless((new GameAccess($request))->canView($game), 404);

        return response()->json(['version' => $game->version, 'status' => $game->status]);
    }

    /** Data the board script needs to offer only legal targets. */
    private function boardData(Engine $engine, ?int $me): array
    {
        $connected = [];
        foreach ($me === null ? [] : $engine->territoriesOf($me) as $t) {
            $connected[$t] = $engine->connected($t);
        }

        return [
            'me' => $me,
            'phase' => $engine->state['phase'],
            'owners' => $engine->state['owners'],
            'adjacency' => $engine->map->adjacency(),
            'connected' => $connected,
            // Under fog of war, counts the player can't see never reach the browser.
            'armies' => ($visible = $engine->visibleTo($me)) === null
                ? $engine->state['armies']
                : array_map(fn ($n) => null, array_diff_key($engine->state['armies'], $visible)) + array_intersect_key($engine->state['armies'], $visible),
            'reserve' => $engine->state['reserve'],
            'capitals' => array_values($engine->capitals()),
            'names' => array_map(fn ($t) => $t['name'], $engine->map->territories),
            'lastBattle' => $engine->state['last_roll'] ? [$engine->state['last_roll']['from'], $engine->state['last_roll']['to']] : null,
            'selection' => session('selection'),
        ];
    }
}
