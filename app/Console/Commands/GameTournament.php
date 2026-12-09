<?php

namespace App\Console\Commands;

use App\Game\Engine;
use App\Game\Map;
use Illuminate\Console\Command;

/**
 * Measures how hard each AI level is for a player: a reference Normal AI,
 * treated as the human, plays against opponents of each level. Use it to
 * check any change to app/Game/Ai.php before shipping.
 */
class GameTournament extends Command
{
    protected $signature = 'game:tournament
        {levels?* : opponent levels to test (default: easy normal hard)}
        {--players=3 : players per game, including the reference player}
        {--games=300 : games per level, spread across maps}
        {--map=* : maps to play (default: all)}';

    protected $description = 'Play AI games and report how often a reference player beats each AI level';

    public function handle(): int
    {
        $levels = $this->argument('levels') ?: Engine::DIFFICULTIES;
        $players = max(2, min(5, (int) $this->option('players')));
        $maps = $this->option('map') ?: Map::available();
        $games = max(count($maps), (int) $this->option('games'));
        $rows = [];

        foreach ($levels as $level) {
            [$wins, $played, $rounds] = [0, 0, 0];
            for ($g = 0; $g < $games; $g++) {
                $engine = $this->play($maps[$g % count($maps)], $level, $players, $me = $g % $players);
                if ($engine->state['winner'] !== null) {
                    $played++;
                    $wins += $engine->state['winner'] === $me ? 1 : 0;
                }
                $rounds += $engine->state['round'];
            }
            $rows[] = [$level, $played, $games - $played, round(100 * $wins / max(1, $played)).'%', round($rounds / $games, 1)];
        }

        $this->info('Reference player vs '.($players - 1).' AI opponents (fair share '.round(100 / $players).'%)');
        $this->table(['opponents', 'finished', 'unfinished', 'player win %', 'avg rounds'], $rows);

        return self::SUCCESS;
    }

    public function play(string $map, string $level, int $players, int $me, ?\Closure $rng = null): Engine
    {
        $engine = Engine::newGame(array_fill(0, $players, 'P'), 0, rng: $rng, map: $map);
        foreach (array_keys($engine->state['players']) as $seat) {
            $engine->state['players'][$seat]['ai'] = true;
            $engine->state['players'][$seat]['level'] = $seat === $me ? 'normal' : $level;
        }
        // The reference seat stands in for the human: AIs treat it as one.
        $engine->state['players'][$me]['proxy'] = true;
        for ($i = 0; $i < 150 && ! $engine->isOver(); $i++) {
            $engine->runAi(simulate: true);
        }

        return $engine;
    }
}
