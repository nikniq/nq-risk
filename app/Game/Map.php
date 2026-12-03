<?php

namespace App\Game;

/**
 * The "Shattered Realms" board: an original 24-territory map in five regions.
 */
final class Map
{
    /** @var array<string, array{name: string, bonus: int, color: string}> */
    public const REGIONS = [
        'borealis' => ['name' => 'Borealis', 'bonus' => 3, 'color' => '#5b7a99'],
        'verdan' => ['name' => 'Verdan', 'bonus' => 3, 'color' => '#5d8a55'],
        'midland' => ['name' => 'Midland', 'bonus' => 4, 'color' => '#9a7c4a'],
        'oriens' => ['name' => 'Oriens', 'bonus' => 2, 'color' => '#8a5a8a'],
        'austral' => ['name' => 'Austral', 'bonus' => 2, 'color' => '#a35d4a'],
    ];

    /** @var array<string, array{name: string, region: string, x: int, y: int}> */
    public const TERRITORIES = [
        'frostholm' => ['name' => 'Frostholm', 'region' => 'borealis', 'x' => 150, 'y' => 80],
        'ironfjord' => ['name' => 'Ironfjord', 'region' => 'borealis', 'x' => 300, 'y' => 70],
        'wolfmark' => ['name' => 'Wolfmark', 'region' => 'borealis', 'x' => 450, 'y' => 95],
        'skaldheim' => ['name' => 'Skaldheim', 'region' => 'borealis', 'x' => 610, 'y' => 75],
        'glacierpoint' => ['name' => 'Glacierpoint', 'region' => 'borealis', 'x' => 770, 'y' => 95],
        'thornwood' => ['name' => 'Thornwood', 'region' => 'verdan', 'x' => 110, 'y' => 220],
        'mossvale' => ['name' => 'Mossvale', 'region' => 'verdan', 'x' => 250, 'y' => 240],
        'emberfield' => ['name' => 'Emberfield', 'region' => 'verdan', 'x' => 95, 'y' => 360],
        'greywater' => ['name' => 'Greywater', 'region' => 'verdan', 'x' => 245, 'y' => 380],
        'lowmarsh' => ['name' => 'Lowmarsh', 'region' => 'verdan', 'x' => 170, 'y' => 490],
        'kingsreach' => ['name' => 'Kingsreach', 'region' => 'midland', 'x' => 400, 'y' => 225],
        'highcross' => ['name' => 'Highcross', 'region' => 'midland', 'x' => 530, 'y' => 210],
        'stonegate' => ['name' => 'Stonegate', 'region' => 'midland', 'x' => 655, 'y' => 245],
        'ashford' => ['name' => 'Ashford', 'region' => 'midland', 'x' => 395, 'y' => 355],
        'duskhollow' => ['name' => 'Duskhollow', 'region' => 'midland', 'x' => 530, 'y' => 345],
        'redcliff' => ['name' => 'Redcliff', 'region' => 'midland', 'x' => 650, 'y' => 375],
        'sunspire' => ['name' => 'Sunspire', 'region' => 'oriens', 'x' => 810, 'y' => 225],
        'jadeport' => ['name' => 'Jadeport', 'region' => 'oriens', 'x' => 910, 'y' => 300],
        'saltmere' => ['name' => 'Saltmere', 'region' => 'oriens', 'x' => 800, 'y' => 375],
        'pearlcoast' => ['name' => 'Pearlcoast', 'region' => 'oriens', 'x' => 905, 'y' => 440],
        'cinderreach' => ['name' => 'Cinderreach', 'region' => 'austral', 'x' => 420, 'y' => 490],
        'dunesea' => ['name' => 'Dunesea', 'region' => 'austral', 'x' => 560, 'y' => 500],
        'coralbay' => ['name' => 'Coralbay', 'region' => 'austral', 'x' => 710, 'y' => 505],
        'southwatch' => ['name' => 'Southwatch', 'region' => 'austral', 'x' => 580, 'y' => 570],
    ];

    /** @var list<array{0: string, 1: string}> */
    public const BORDERS = [
        // Borealis
        ['frostholm', 'ironfjord'], ['ironfjord', 'wolfmark'], ['wolfmark', 'skaldheim'], ['skaldheim', 'glacierpoint'],
        // Verdan
        ['thornwood', 'mossvale'], ['thornwood', 'emberfield'], ['mossvale', 'greywater'], ['mossvale', 'emberfield'],
        ['emberfield', 'greywater'], ['emberfield', 'lowmarsh'], ['greywater', 'lowmarsh'],
        // Midland
        ['kingsreach', 'highcross'], ['highcross', 'stonegate'], ['kingsreach', 'ashford'], ['highcross', 'duskhollow'],
        ['highcross', 'ashford'], ['stonegate', 'redcliff'], ['ashford', 'duskhollow'], ['duskhollow', 'redcliff'],
        // Oriens
        ['sunspire', 'jadeport'], ['sunspire', 'saltmere'], ['jadeport', 'saltmere'], ['jadeport', 'pearlcoast'], ['saltmere', 'pearlcoast'],
        // Austral
        ['cinderreach', 'dunesea'], ['dunesea', 'coralbay'], ['dunesea', 'southwatch'], ['cinderreach', 'southwatch'], ['coralbay', 'southwatch'],
        // Cross-region
        ['frostholm', 'thornwood'], ['ironfjord', 'mossvale'], ['wolfmark', 'kingsreach'], ['skaldheim', 'stonegate'],
        ['glacierpoint', 'sunspire'], ['mossvale', 'kingsreach'], ['greywater', 'ashford'], ['lowmarsh', 'cinderreach'],
        ['stonegate', 'sunspire'], ['redcliff', 'saltmere'], ['redcliff', 'coralbay'], ['duskhollow', 'dunesea'],
        ['ashford', 'cinderreach'], ['pearlcoast', 'coralbay'],
    ];

    /** @return list<string> */
    public static function ids(): array
    {
        return array_keys(self::TERRITORIES);
    }

    public static function exists(string $id): bool
    {
        return isset(self::TERRITORIES[$id]);
    }

    /** @return array<string, list<string>> */
    public static function adjacency(): array
    {
        static $adjacency = null;

        if ($adjacency === null) {
            $adjacency = array_fill_keys(self::ids(), []);
            foreach (self::BORDERS as [$a, $b]) {
                $adjacency[$a][] = $b;
                $adjacency[$b][] = $a;
            }
        }

        return $adjacency;
    }

    /** @return list<string> */
    public static function neighbors(string $id): array
    {
        return self::adjacency()[$id] ?? [];
    }

    public static function adjacent(string $a, string $b): bool
    {
        return in_array($b, self::neighbors($a), true);
    }

    /** @return list<string> */
    public static function regionTerritories(string $region): array
    {
        return array_keys(array_filter(self::TERRITORIES, fn ($t) => $t['region'] === $region));
    }
}
