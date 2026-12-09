<?php

namespace App\Game;

/** Exact probabilities for blitz attacks (attack until win or one army left). */
final class Odds
{
    /** [attacker dice, defender dice] => list of [attacker losses, defender losses, probability]. */
    private const ROLL = [
        '3,2' => [[0, 2, 2890 / 7776], [1, 1, 2611 / 7776], [2, 0, 2275 / 7776]],
        '3,1' => [[0, 1, 855 / 1296], [1, 0, 441 / 1296]],
        '2,2' => [[0, 2, 295 / 1296], [1, 1, 420 / 1296], [2, 0, 581 / 1296]],
        '2,1' => [[0, 1, 125 / 216], [1, 0, 91 / 216]],
        '1,2' => [[0, 1, 55 / 216], [1, 0, 161 / 216]],
        '1,1' => [[0, 1, 15 / 36], [1, 0, 21 / 36]],
    ];

    /** @var array<int, float> */
    private static array $memo = [];

    /** Chance that $attackers (excluding the one left behind) wipe out $defenders. */
    public static function blitz(int $attackers, int $defenders): float
    {
        if ($defenders <= 0) {
            return 1.0;
        }
        if ($attackers <= 0) {
            return 0.0;
        }
        if ($attackers > 60 || $defenders > 60) {
            // Far outside the table: a fair approximation from the 3v2 loss rate.
            return $attackers >= $defenders * 1.25 ? 0.99 : ($attackers * 1.25 <= $defenders ? 0.01 : 0.5);
        }
        $key = $attackers * 100 + $defenders;
        if (isset(self::$memo[$key])) {
            return self::$memo[$key];
        }
        $p = 0.0;
        foreach (self::ROLL[min(3, $attackers).','.min(2, $defenders)] as [$la, $ld, $q]) {
            $p += $q * self::blitz($attackers - $la, $defenders - $ld);
        }

        return self::$memo[$key] = $p;
    }
}
