<?php

namespace App\Game;

use App\Models\Game;
use Closure;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * One shared scenario per day: the date seeds the map, opponents, rules and
 * the starting deal, so everyone starts from the same position.
 */
final class DailyChallenge
{
    public function __construct(public readonly string $date) {}

    public static function today(): self
    {
        return new self(now()->toDateString());
    }

    private function randomizer(string $salt = ''): Randomizer
    {
        return new Randomizer(new Mt19937(crc32('nq-daily:'.$this->date.$salt)));
    }

    /** @return array{map: string, opponents: int, difficulty: string, rules: list<string>} */
    public function setup(): array
    {
        $r = $this->randomizer();
        $maps = Map::available();
        $variants = [[], ['capitals'], ['missions'], ['fog'], ['capitals', 'fog'], ['missions', 'fog']];

        return [
            'map' => $maps[$r->getInt(0, count($maps) - 1)],
            'opponents' => $r->getInt(2, 3),
            'difficulty' => $r->getInt(0, 2) === 0 ? 'hard' : 'normal',
            'rules' => $variants[$r->getInt(0, count($variants) - 1)],
        ];
    }

    /** Deterministic dice for dealing the board (play afterwards is random). */
    public function rng(): Closure
    {
        $r = $this->randomizer(':deal');

        return fn (int $min, int $max): int => $r->getInt($min, $max);
    }

    public function start(string $name): Engine
    {
        $s = $this->setup();
        $engine = Engine::newGame($name, $s['opponents'], $this->rng(), $s['difficulty'], $s['map'], $s['rules']);
        $engine->state['daily'] = $this->date;

        return $engine;
    }

    /**
     * Fastest signed-in wins of the day, best per player.
     *
     * @return list<array{name: string, rounds: int}>
     */
    public function leaders(int $limit = 10): array
    {
        $best = [];
        Game::query()->with('user:id,name')->where('mode', 'solo')->where('status', 'won')->whereNotNull('user_id')
            ->where('created_at', '>=', now()->parse($this->date)->startOfDay())
            ->get(['id', 'user_id', 'state'])
            ->filter(fn (Game $g) => ($g->state['daily'] ?? null) === $this->date)
            ->each(function (Game $g) use (&$best) {
                $rounds = $g->state['round'];
                if (! isset($best[$g->user_id]) || $rounds < $best[$g->user_id]['rounds']) {
                    $best[$g->user_id] = ['name' => $g->user->name, 'rounds' => $rounds];
                }
            });
        usort($best, fn ($a, $b) => $a['rounds'] <=> $b['rounds']);

        return array_slice($best, 0, $limit);
    }
}
