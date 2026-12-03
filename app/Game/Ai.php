<?php

namespace App\Game;

/**
 * A simple, aggressive opponent: masses armies on one front, attacks when it
 * has the numbers, then pulls idle interior armies forward.
 */
class Ai
{
    private const MAX_ATTACKS = 40;

    public function __construct(private Engine $engine) {}

    public function takeTurn(): void
    {
        $this->reinforce();
        $this->attack();
        if (! $this->engine->isOver()) {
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

        for ($i = 0; $i < self::MAX_ATTACKS && $e->state['phase'] === 'attack'; $i++) {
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
            foreach (Map::neighbors($t) as $n) {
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
            foreach (Map::neighbors($t) as $n) {
                if ($e->state['owners'][$n] === $p) {
                    continue;
                }
                $score = $mine - $e->state['armies'][$n] + $this->regionPull($n, $p);
                if ($mine > $e->state['armies'][$n] + 1 && $score > $bestScore) {
                    [$best, $bestScore] = [[$t, $n], $score];
                }
            }
        }

        return $best;
    }

    /** Prefer targets in regions the player already mostly holds. */
    private function regionPull(string $territory, int $p): int
    {
        $region = Map::regionTerritories(Map::TERRITORIES[$territory]['region']);
        $owned = count(array_filter($region, fn ($t) => $this->engine->state['owners'][$t] === $p));

        return intdiv($owned * 4, count($region));
    }

    private function bordersEnemy(string $territory, int $p): bool
    {
        foreach (Map::neighbors($territory) as $n) {
            if ($this->engine->state['owners'][$n] !== $p) {
                return true;
            }
        }

        return false;
    }
}
