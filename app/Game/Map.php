<?php

namespace App\Game;

/**
 * World board: 36 territories on six continents. Positions are longitude/latitude
 * projected onto a 2000x830 canvas (generated; edit coordinates, not pixels).
 */
final class Map
{
    public const ID = 'world';

    public const WIDTH = 2000;

    public const HEIGHT = 830;

    /** @var array<string, array{name: string, bonus: int, color: string, lx: int, ly: int}> */
    public const REGIONS = [
        'north_america' => ['name' => 'North America', 'bonus' => 5, 'color' => '#c9a55a', 'lx' => 263, 'ly' => 459],
        'south_america' => ['name' => 'South America', 'bonus' => 2, 'color' => '#6aa36a', 'lx' => 375, 'ly' => 594],
        'europe' => ['name' => 'Europe', 'bonus' => 5, 'color' => '#5b86b8', 'lx' => 739, 'ly' => 224],
        'africa' => ['name' => 'Africa', 'bonus' => 3, 'color' => '#c27a45', 'lx' => 896, 'ly' => 582],
        'asia' => ['name' => 'Asia', 'bonus' => 7, 'color' => '#9b7ab8', 'lx' => 1439, 'ly' => 482],
        'oceania' => ['name' => 'Oceania', 'bonus' => 2, 'color' => '#4aa3a3', 'lx' => 1859, 'ly' => 549],
    ];

    /** @var array<string, array{name: string, region: string, x: int, y: int}> */
    public const TERRITORIES = [
        'alaska' => ['name' => 'Alaska', 'region' => 'north_america', 'x' => 112, 'y' => 118],
        'western_canada' => ['name' => 'Western Canada', 'region' => 'north_america', 'x' => 302, 'y' => 134],
        'eastern_canada' => ['name' => 'Eastern Canada', 'region' => 'north_america', 'x' => 515, 'y' => 168],
        'greenland' => ['name' => 'Greenland', 'region' => 'north_america', 'x' => 728, 'y' => 62],
        'western_us' => ['name' => 'Western US', 'region' => 'north_america', 'x' => 325, 'y' => 241],
        'eastern_us' => ['name' => 'Eastern US', 'region' => 'north_america', 'x' => 493, 'y' => 263],
        'mexico' => ['name' => 'Mexico', 'region' => 'north_america', 'x' => 398, 'y' => 353],
        'andes' => ['name' => 'Andes', 'region' => 'south_america', 'x' => 549, 'y' => 470],
        'amazonia' => ['name' => 'Amazonia', 'region' => 'south_america', 'x' => 672, 'y' => 515],
        'pampas' => ['name' => 'Pampas', 'region' => 'south_america', 'x' => 599, 'y' => 661],
        'british_isles' => ['name' => 'British Isles', 'region' => 'europe', 'x' => 890, 'y' => 151],
        'scandinavia' => ['name' => 'Scandinavia', 'region' => 'europe', 'x' => 1025, 'y' => 73],
        'iberia' => ['name' => 'Iberia', 'region' => 'europe', 'x' => 913, 'y' => 258],
        'france' => ['name' => 'France', 'region' => 'europe', 'x' => 969, 'y' => 202],
        'central_europe' => ['name' => 'Central Europe', 'region' => 'europe', 'x' => 1109, 'y' => 157],
        'balkans' => ['name' => 'Balkans', 'region' => 'europe', 'x' => 1114, 'y' => 235],
        'russia' => ['name' => 'Russia', 'region' => 'europe', 'x' => 1221, 'y' => 146],
        'maghreb' => ['name' => 'Maghreb', 'region' => 'africa', 'x' => 963, 'y' => 314],
        'sahel' => ['name' => 'Sahel', 'region' => 'africa', 'x' => 974, 'y' => 398],
        'egypt' => ['name' => 'Egypt', 'region' => 'africa', 'x' => 1131, 'y' => 330],
        'horn_of_africa' => ['name' => 'Horn of Africa', 'region' => 'africa', 'x' => 1198, 'y' => 431],
        'congo' => ['name' => 'Congo', 'region' => 'africa', 'x' => 1086, 'y' => 487],
        'southern_africa' => ['name' => 'Southern Africa', 'region' => 'africa', 'x' => 1103, 'y' => 616],
        'middle_east' => ['name' => 'Middle East', 'region' => 'asia', 'x' => 1221, 'y' => 302],
        'central_asia' => ['name' => 'Central Asia', 'region' => 'asia', 'x' => 1338, 'y' => 224],
        'siberia' => ['name' => 'Siberia', 'region' => 'asia', 'x' => 1512, 'y' => 112],
        'mongolia' => ['name' => 'Mongolia', 'region' => 'asia', 'x' => 1546, 'y' => 207],
        'china' => ['name' => 'China', 'region' => 'asia', 'x' => 1568, 'y' => 297],
        'far_east' => ['name' => 'Far East', 'region' => 'asia', 'x' => 1747, 'y' => 134],
        'japan' => ['name' => 'Japan', 'region' => 'asia', 'x' => 1747, 'y' => 258],
        'india' => ['name' => 'India', 'region' => 'asia', 'x' => 1400, 'y' => 353],
        'southeast_asia' => ['name' => 'Southeast Asia', 'region' => 'asia', 'x' => 1540, 'y' => 392],
        'indonesia' => ['name' => 'Indonesia', 'region' => 'oceania', 'x' => 1607, 'y' => 487],
        'west_australia' => ['name' => 'Western Australia', 'region' => 'oceania', 'x' => 1618, 'y' => 610],
        'east_australia' => ['name' => 'Eastern Australia', 'region' => 'oceania', 'x' => 1798, 'y' => 633],
        'new_zealand' => ['name' => 'New Zealand', 'region' => 'oceania', 'x' => 1926, 'y' => 706],
    ];

    /** @var list<array{0: string, 1: string}> */
    public const BORDERS = [
        ['alaska', 'western_canada'],
        ['western_canada', 'eastern_canada'],
        ['western_canada', 'western_us'],
        ['eastern_canada', 'eastern_us'],
        ['eastern_canada', 'greenland'],
        ['western_canada', 'greenland'],
        ['western_us', 'eastern_us'],
        ['western_us', 'mexico'],
        ['eastern_us', 'mexico'],
        ['andes', 'amazonia'],
        ['andes', 'pampas'],
        ['amazonia', 'pampas'],
        ['british_isles', 'scandinavia'],
        ['british_isles', 'france'],
        ['iberia', 'france'],
        ['france', 'central_europe'],
        ['central_europe', 'scandinavia'],
        ['central_europe', 'balkans'],
        ['central_europe', 'russia'],
        ['scandinavia', 'russia'],
        ['balkans', 'russia'],
        ['maghreb', 'sahel'],
        ['maghreb', 'egypt'],
        ['sahel', 'egypt'],
        ['sahel', 'congo'],
        ['egypt', 'horn_of_africa'],
        ['horn_of_africa', 'congo'],
        ['congo', 'southern_africa'],
        ['horn_of_africa', 'southern_africa'],
        ['middle_east', 'central_asia'],
        ['middle_east', 'india'],
        ['central_asia', 'siberia'],
        ['central_asia', 'china'],
        ['central_asia', 'india'],
        ['siberia', 'mongolia'],
        ['siberia', 'far_east'],
        ['mongolia', 'china'],
        ['mongolia', 'far_east'],
        ['china', 'india'],
        ['china', 'southeast_asia'],
        ['china', 'far_east'],
        ['far_east', 'japan'],
        ['india', 'southeast_asia'],
        ['indonesia', 'west_australia'],
        ['indonesia', 'east_australia'],
        ['west_australia', 'east_australia'],
        ['east_australia', 'new_zealand'],
        ['mexico', 'andes'],
        ['greenland', 'british_isles'],
        ['iberia', 'maghreb'],
        ['balkans', 'egypt'],
        ['amazonia', 'sahel'],
        ['middle_east', 'egypt'],
        ['middle_east', 'horn_of_africa'],
        ['middle_east', 'balkans'],
        ['central_asia', 'russia'],
        ['siberia', 'russia'],
        ['southeast_asia', 'indonesia'],
        ['far_east', 'alaska'],
    ];

    /** Land outlines drawn behind the board, as SVG polygon point lists. */
    public const LANDMASSES = [
        'north_america' => '22,101 56,78 179,78 263,67 431,62 515,78 616,134 655,179 594,218 571,235 538,274 510,302 515,330 498,308 459,302 420,325 420,358 470,353 476,386 498,420 526,426 487,409 448,386 375,358 347,336 319,302 308,286 269,246 269,202 235,162 179,134 112,146 39,134',
        'greenland' => '655,134 711,134 851,78 862,22 767,6 627,11 560,34 638,67',
        'south_america' => '526,426 627,414 683,470 767,504 739,594 694,622 638,666 599,706 582,778 543,750 560,638 571,571 538,549 510,498 515,459',
        'eurasia' => '907,269 913,230 952,224 935,202 974,185 1008,168 1019,146 991,123 1047,84 1103,73 1187,90 1299,78 1411,62 1523,39 1635,62 1747,67 1859,78 1971,90 1971,106 1915,134 1876,151 1831,140 1758,174 1747,213 1702,230 1680,258 1674,274 1646,263 1646,297 1635,330 1579,358 1568,381 1557,414 1540,459 1523,431 1512,386 1478,347 1456,353 1411,386 1394,426 1372,370 1338,330 1288,330 1277,325 1254,336 1271,375 1210,403 1198,381 1159,314 1154,297 1165,269 1120,263 1109,246 1092,263 1075,246 1036,218 1053,241 1030,258 1008,224 980,230 958,263',
        'britain' => '930,190 974,185 963,168 952,140 930,146 907,179',
        'africa' => '868,353 907,302 930,274 1019,263 1075,291 1142,297 1154,314 1204,403 1249,403 1187,482 1187,554 1159,605 1142,633 1075,666 1058,638 1030,566 1036,498 1014,448 918,448 868,392',
        'japan' => '1691,297 1719,280 1747,269 1758,246 1753,218 1742,235 1725,269 1691,280',
        'indonesia' => '1495,442 1551,504 1607,515 1663,521 1747,515 1753,487 1691,476 1624,442 1568,459 1523,470',
        'australia' => '1602,594 1646,566 1691,538 1730,538 1758,532 1781,577 1820,616 1803,678 1753,683 1702,650 1607,661',
        'new_zealand' => '1926,661 1960,683 1938,700 1904,728 1898,717 1926,694',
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
