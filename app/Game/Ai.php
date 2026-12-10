<?php

namespace App\Game;

/**
 * A simple, aggressive opponent: masses armies on one front, attacks when it
 * has the numbers, then pulls idle interior armies forward.
 */
class Ai
{
    /**
     * Per difficulty. Calibrated with `php artisan game:tournament` against a
     * reference player in 4-player games (player win rate: easy ~41%,
     * normal ~26%, hard ~12%). Hard's edge comes from pressing the human and
     * not wasting armies on other AIs; raw aggression alone made AIs maul each
     * other and the game *easier*.
     */
    private const PROFILES = [
        'easy' => ['margin' => 3, 'attacks' => 6, 'fortify' => false, 'hunt' => false, 'spare_humans' => 3],
        'normal' => ['margin' => 1, 'attacks' => 40, 'fortify' => true, 'hunt' => false],
        'hard' => ['margin' => 1, 'attacks' => 60, 'fortify' => true, 'hunt' => true, 'smart' => true,
            'odds' => 0.55, 'card_odds' => 0.4, 'push' => true, 'rivals' => 1, 'ai_odds' => 0.7],
    ];

    private array $profile;

    public function __construct(private Engine $engine)
    {
        // A player may carry their own level (mixed tables, tournaments); else the campaign's.
        $level = $engine->state['players'][$engine->current()]['level'] ?? $engine->difficulty();
        $this->profile = self::PROFILES[$level];
    }

    /** Play out the rest of the turn from whatever phase it is in. */
    public function takeTurn(): void
    {
        $e = $this->engine;
        if ($e->state['phase'] === 'reinforce') {
            $this->reinforce();
        }
        if ($e->state['phase'] === 'occupy') {
            $e->occupy($e->state['armies'][$e->state['pending']['from']] - 1);
        }
        if ($e->state['phase'] === 'attack') {
            $this->attack();
        }
        if ($e->state['phase'] === 'fortify') {
            $this->fortify();
        }
    }

    private function reinforce(): void
    {
        $e = $this->engine;
        $p = $e->current();

        while ($set = $e->findSet($p)) {
            $e->trade($set);
        }

        if ($e->state['reserve'] > 0) {
            $front = ($this->profile['smart'] ?? false) && ($this->profile['smart_front'] ?? true) ? $this->smartFront($p) : $this->bestFront($p);
            $e->place($front, $e->state['reserve']);
        }
    }

    private function attack(): void
    {
        $e = $this->engine;
        $p = $e->current();

        for ($i = 0; $i < $this->profile['attacks'] && $e->state['phase'] === 'attack'; $i++) {
            $target = ($this->profile['smart'] ?? false) ? $this->smartTarget($p) : $this->bestTarget($p);
            if (! $target) {
                break;
            }

            $e->attack($target[0], $target[1], 3, true);

            if ($e->state['phase'] === 'occupy') {
                $from = $e->state['pending']['from'];
                $movable = $e->state['armies'][$from] - 1;
                // Keep a garrison only if the source still borders enemies.
                $count = ($this->profile['smart'] ?? false) && ($this->profile['smart_occupy'] ?? true)
                    ? $this->smartOccupy($from, $e->state['pending']['to'], $e->state['pending']['min'], $movable, $p)
                    : ($this->bordersEnemy($from, $p) ? max($e->state['pending']['min'], intdiv($movable + 1, 2)) : $movable);
                $e->occupy($count);
            }
        }

        if ($e->state['phase'] === 'attack') {
            $e->endAttack();
        }
    }

    private function fortify(): void
    {
        $e = $this->engine;
        $p = $e->current();
        $best = null;

        if (! $this->profile['fortify']) {
            $e->endTurn();

            return;
        }

        if (($this->profile['smart'] ?? false) && ($this->profile['smart_fortify'] ?? true)) {
            $move = $this->smartFortify($p);
            $move ? $e->fortify(...$move) : $e->endTurn();

            return;
        }

        foreach ($e->territoriesOf($p) as $t) {
            $spare = $e->state['armies'][$t] - 1;
            if ($spare < 1 || $this->bordersEnemy($t, $p)) {
                continue;
            }
            foreach ($e->connected($t) as $dest) {
                if ($this->bordersEnemy($dest, $p) && (! $best || $spare > $best[2])) {
                    $best = [$t, $dest, $spare];
                }
            }
        }

        $best ? $e->fortify(...$best) : $e->endTurn();
    }

    /** Border territory with the best odds against its weakest enemy neighbour. */
    private function bestFront(int $p): string
    {
        $e = $this->engine;
        $best = null;
        $bestScore = PHP_INT_MIN;

        foreach ($e->territoriesOf($p) as $t) {
            foreach ($this->engine->map->neighbors($t) as $n) {
                if ($e->state['owners'][$n] === $p) {
                    continue;
                }
                $score = $e->state['armies'][$t] - $e->state['armies'][$n] + $this->regionPull($n, $p);
                if ($score > $bestScore) {
                    [$best, $bestScore] = [$t, $score];
                }
            }
        }

        return $best ?? $e->territoriesOf($p)[0];
    }

    /** @return array{0: string, 1: string}|null */
    private function bestTarget(int $p): ?array
    {
        $e = $this->engine;
        $best = null;
        $bestScore = 0;

        foreach ($e->territoriesOf($p) as $t) {
            $mine = $e->state['armies'][$t];
            if ($mine < 3) {
                continue;
            }
            foreach ($this->engine->map->neighbors($t) as $n) {
                if ($e->state['owners'][$n] === $p) {
                    continue;
                }
                $score = $mine - $e->state['armies'][$n] + $this->regionPull($n, $p);
                $margin = $this->profile['margin'] + ($this->isHuman($e->state['owners'][$n]) ? ($this->profile['spare_humans'] ?? 0) : 0);
                if ($mine > $e->state['armies'][$n] + $margin && $score > $bestScore) {
                    [$best, $bestScore] = [[$t, $n], $score];
                }
            }
        }

        return $best;
    }

    // ---------------------------------------------------------------- hard AI

    /** Enemy armies that could strike this territory. */
    private function threat(string $t, int $p): int
    {
        $e = $this->engine;
        $sum = 0;
        foreach ($e->map->neighbors($t) as $n) {
            if ($e->state['owners'][$n] !== $p) {
                $sum += $e->state['armies'][$n] - 1;
            }
        }

        return $sum;
    }

    /** Humans (or a simulated stand-in) are the AI's real opponents. */
    private function isHuman(int $seat): bool
    {
        $pl = $this->engine->state['players'][$seat];

        return ! $pl['ai'] || ! empty($pl['proxy']);
    }

    /** Strategic worth of taking $t: region progress, broken bonuses, eliminations. */
    private function targetValue(string $t, int $p): float
    {
        $e = $this->engine;
        $map = $e->map;
        $region = $map->territories[$t]['region'];
        $members = $map->regionTerritories($region);
        $owners = array_map(fn ($x) => $e->state['owners'][$x], $members);
        $mine = count(array_filter($owners, fn ($o) => $o === $p));
        $bonus = $map->regions[$region]['bonus'];
        $defender = $e->state['owners'][$t];

        $value = 1 + $bonus * ($mine + 1) / count($members);
        if ($mine + 1 === count($members)) {
            $value += 2 * $bonus; // completes the region
        }
        if (count(array_unique($owners)) === 1) {
            $value += 1.5 * $bonus; // breaks someone's bonus
        }
        if ($mission = $e->mission($p)) {
            // Chase the secret mission: its regions, or the rival it names.
            if ($mission['type'] === 'regions' && in_array($region, $mission['regions'], true)) {
                $value += 3 + $bonus;
            }
            if ($mission['type'] === 'destroy' && $defender === $mission['target']) {
                $value += 3 + 6 / max(1, count($e->territoriesOf($defender)));
            }
        }
        if ($e->isCapital($t)) {
            // Capitals win the game outright when all are held.
            $held = count(array_intersect($e->capitals(), $e->territoriesOf($p)));
            $value += 4 + 4 * $held;
        }
        if ($leader = $this->profile['leader'] ?? 0) {
            // Gang up on whoever is ahead: weight by the defender's share of the board.
            $share = count($e->territoriesOf($defender)) / count($e->state['owners']);
            $value += $leader * $share * 10;
        }
        if (count($e->territoriesOf($defender)) === 1) {
            $value += 3 + count($e->state['players'][$defender]['cards']); // eliminates them, takes cards
        }

        return $value;
    }

    /** Best attack by win chance × value; always try to earn this turn's card. */
    private function smartTarget(int $p): ?array
    {
        $e = $this->engine;
        $best = null;
        $bestScore = 0.0;
        $needCard = ! $e->state['conquered'];

        foreach ($e->territoriesOf($p) as $t) {
            $attackers = $e->state['armies'][$t] - 1;
            if ($attackers < 1) {
                continue;
            }
            foreach ($e->map->neighbors($t) as $n) {
                if ($e->state['owners'][$n] === $p) {
                    continue;
                }
                $odds = Odds::blitz($attackers, $e->state['armies'][$n]);
                $threshold = $needCard ? ($this->profile['card_odds'] ?? 0.5) : ($this->profile['odds'] ?? 0.7);
                // Rivals mode: press the human; only fight other AIs at very good odds.
                $rivals = $this->profile['rivals'] ?? 0;
                if ($rivals && ! $this->isHuman($e->state['owners'][$n])) {
                    $threshold = max($threshold, $this->profile['ai_odds'] ?? 0.85);
                }
                if ($odds < $threshold) {
                    continue;
                }
                $score = $odds * $this->targetValue($n, $p) + ($needCard ? 2 : 0)
                    + ($rivals && $this->isHuman($e->state['owners'][$n]) ? $rivals : 0);
                if ($score > $bestScore) {
                    [$best, $bestScore] = [[$t, $n], $score];
                }
            }
        }

        return $best;
    }

    /** Reinforce the frontier with the best follow-up attack, or the most threatened holding. */
    private function smartFront(int $p): string
    {
        $e = $this->engine;
        $reserve = $e->state['reserve'];
        $best = null;
        $bestScore = -INF;

        foreach ($e->territoriesOf($p) as $t) {
            $threat = $this->threat($t, $p);
            if ($threat === 0 && ! $this->bordersEnemy($t, $p)) {
                continue;
            }
            $armies = $e->state['armies'][$t] + $reserve - 1;
            $attack = 0.0;
            foreach ($e->map->neighbors($t) as $n) {
                if ($e->state['owners'][$n] !== $p) {
                    $attack = max($attack, Odds::blitz($armies, $e->state['armies'][$n]) * $this->targetValue($n, $p));
                }
            }
            // Defend completed regions under pressure.
            $region = $e->map->territories[$t]['region'];
            $held = array_diff($e->map->regionTerritories($region), $e->territoriesOf($p)) === [];
            $defend = $held ? max(0, $threat - $e->state['armies'][$t]) * 0.4 : 0;
            $score = $attack + $defend;
            if ($score > $bestScore) {
                [$best, $bestScore] = [$t, $score];
            }
        }

        return $best ?? $this->bestFront($p);
    }

    /** After a conquest, put armies where the danger (and the next targets) are. */
    private function smartOccupy(string $from, string $to, int $min, int $max, int $p): int
    {
        if ($this->profile['push'] ?? false) {
            // Keep the stack rolling: everything moves forward unless the source is exposed.
            $keep = (int) ceil($this->threat($from, $p) * ($this->profile['keep'] ?? 0.0));

            return max($min, $max - $keep);
        }
        $fromThreat = $this->threat($from, $p);
        $toThreat = $this->threat($to, $p) + 1;
        $share = $toThreat / max(1, $fromThreat + $toThreat);

        return max($min, min($max, (int) round(($max + 1) * $share)));
    }

    /** Move idle armies to the most threatened connected border. */
    private function smartFortify(int $p): ?array
    {
        $e = $this->engine;
        $best = null;
        $bestGain = 0;

        foreach ($e->territoriesOf($p) as $t) {
            $spare = $e->state['armies'][$t] - 1 - (int) ceil($this->threat($t, $p) * 0.5);
            if ($spare < 1) {
                continue;
            }
            foreach ($e->connected($t) as $dest) {
                $need = $this->threat($dest, $p) - $e->state['armies'][$dest];
                if ($need > 0 && $need - $this->threat($t, $p) > $bestGain) {
                    [$best, $bestGain] = [[$t, $dest, min($spare, $need + 2)], $need - $this->threat($t, $p)];
                }
            }
        }

        return $best;
    }

    /** Prefer targets in regions the player already mostly holds. */
    private function regionPull(string $territory, int $p): int
    {
        $map = $this->engine->map;
        $regionKey = $map->territories[$territory]['region'];
        $region = $map->regionTerritories($regionKey);
        $owners = array_map(fn ($t) => $this->engine->state['owners'][$t], $region);
        $owned = count(array_filter($owners, fn ($o) => $o === $p));
        $pull = intdiv($owned * 4, count($region));

        // Hard AI goes out of its way to break anyone else's region bonus.
        if ($this->profile['hunt'] && count(array_unique($owners)) === 1 && $owners[0] !== $p) {
            $pull += 4 + $map->regions[$regionKey]['bonus'];
        }

        return $pull;
    }

    private function bordersEnemy(string $territory, int $p): bool
    {
        foreach ($this->engine->map->neighbors($territory) as $n) {
            if ($this->engine->state['owners'][$n] !== $p) {
                return true;
            }
        }

        return false;
    }
}
