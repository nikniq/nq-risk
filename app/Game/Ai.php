<?php

namespace App\Game;

/**
 * A simple, aggressive opponent: masses armies on one front, attacks when it
 * has the numbers, then pulls idle interior armies forward.
 */
class Ai
{
    /** Per difficulty: margin needed to attack, attack budget, whether it fortifies and hunts bonuses. */
    private const PROFILES = [
        'easy' => ['margin' => 3, 'attacks' => 6, 'fortify' => false, 'hunt' => false],
        'normal' => ['margin' => 1, 'attacks' => 40, 'fortify' => true, 'hunt' => false],
        'hard' => ['margin' => 1, 'attacks' => 60, 'fortify' => true, 'hunt' => true],
    ];

    private array $profile;

    public function __construct(private Engine $engine)
    {
        $this->profile = self::PROFILES[$engine->difficulty()];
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
            $e->place($this->bestFront($p), $e->state['reserve']);
        }
    }

    private function attack(): void
    {
        $e = $this->engine;
        $p = $e->current();

        for ($i = 0; $i < $this->profile['attacks'] && $e->state['phase'] === 'attack'; $i++) {
            $target = $this->bestTarget($p);
            if (! $target) {
                break;
            }

            $e->attack($target[0], $target[1], 3, true);

            if ($e->state['phase'] === 'occupy') {
                $from = $e->state['pending']['from'];
                $movable = $e->state['armies'][$from] - 1;
                // Keep a garrison only if the source still borders enemies.
                $count = $this->bordersEnemy($from, $p) ? max($e->state['pending']['min'], intdiv($movable + 1, 2)) : $movable;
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
                if ($mine > $e->state['armies'][$n] + $this->profile['margin'] && $score > $bestScore) {
                    [$best, $bestScore] = [[$t, $n], $score];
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
