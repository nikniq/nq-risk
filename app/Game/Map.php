<?php

namespace App\Game;

use InvalidArgumentException;

/**
 * A board: territories grouped into bonus regions, joined by borders.
 * Definitions live in app/Game/Maps/{id}.php.
 */
final class Map
{
    public const DEFAULT = 'world';

    /** Campaigns created before maps were selectable used this board. */
    public const LEGACY = 'realms';

    /** @var array<string, self> */
    private static array $cache = [];

    /** @var array<string, list<string>> */
    private array $adjacency = [];

    /**
     * @param  array<string, array{name: string, bonus: int, color: string, lx?: int, ly?: int}>  $regions
     * @param  array<string, array{name: string, region: string, x: int, y: int}>  $territories
     * @param  list<array{0: string, 1: string}>  $borders
     * @param  array<string, string>  $landmasses  SVG polygon point lists
     * @param  array<int, int>  $armies  starting armies keyed by player count
     */
    private function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $description,
        public readonly int $width,
        public readonly int $height,
        public readonly array $armies,
        public readonly array $regions,
        public readonly array $territories,
        public readonly array $borders,
        public readonly array $landmasses,
    ) {
        $this->adjacency = array_fill_keys(array_keys($territories), []);
        foreach ($borders as [$a, $b]) {
            $this->adjacency[$a][] = $b;
            $this->adjacency[$b][] = $a;
        }
    }

    /** @return list<string> */
    public static function available(): array
    {
        return array_map(fn ($f) => basename($f, '.php'), glob(__DIR__.'/Maps/*.php'));
    }

    public static function has(string $id): bool
    {
        return in_array($id, self::available(), true);
    }

    public static function get(string $id): self
    {
        if (! self::has($id)) {
            throw new InvalidArgumentException("Unknown map [$id].");
        }

        if (! isset(self::$cache[$id])) {
            $d = require __DIR__."/Maps/{$id}.php";
            self::$cache[$id] = new self($id, $d['name'], $d['description'], $d['width'], $d['height'], $d['armies'],
                $d['regions'], $d['territories'], $d['borders'], $d['landmasses'] ?? []);
        }

        return self::$cache[$id];
    }

    /** @return array<string, self> */
    public static function all(): array
    {
        $maps = [];
        foreach (self::available() as $id) {
            $maps[$id] = self::get($id);
        }
        uasort($maps, fn ($a, $b) => [$a->id !== self::DEFAULT, count($a->territories)] <=> [$b->id !== self::DEFAULT, count($b->territories)]);

        return $maps;
    }

    /** @return list<string> */
    public function ids(): array
    {
        return array_keys($this->territories);
    }

    public function exists(string $id): bool
    {
        return isset($this->territories[$id]);
    }

    /** @return array<string, list<string>> */
    public function adjacency(): array
    {
        return $this->adjacency;
    }

    /** @return list<string> */
    public function neighbors(string $id): array
    {
        return $this->adjacency[$id] ?? [];
    }

    public function adjacent(string $a, string $b): bool
    {
        return in_array($b, $this->neighbors($a), true);
    }

    /** @return list<string> */
    public function regionTerritories(string $region): array
    {
        return array_keys(array_filter($this->territories, fn ($t) => $t['region'] === $region));
    }

    public function name(string $territory): string
    {
        return $this->territories[$territory]['name'];
    }

    /** Where to print a region's name: its configured spot, or below its territories. */
    public function regionLabel(string $region): array
    {
        $r = $this->regions[$region];
        if (isset($r['lx'], $r['ly'])) {
            return [$r['lx'], $r['ly']];
        }

        $points = array_map(fn ($t) => $this->territories[$t], $this->regionTerritories($region));
        $x = array_sum(array_column($points, 'x')) / count($points);

        return [$x, min($this->height - 14, max(array_column($points, 'y')) + 100)];
    }

    /**
     * Land shapes to draw. Maps without drawn outlines get one rounded hull per
     * region (rendered with a thick round stroke so it reads as an island).
     *
     * @return list<array{points: string, region: string|null}>
     */
    public function landShapes(): array
    {
        if ($this->landmasses !== []) {
            return array_map(fn ($p) => ['points' => $p, 'region' => null], array_values($this->landmasses));
        }

        $shapes = [];
        foreach (array_keys($this->regions) as $region) {
            $points = array_map(fn ($t) => [$this->territories[$t]['x'], $this->territories[$t]['y']], $this->regionTerritories($region));
            $shapes[] = ['points' => implode(' ', array_map(fn ($p) => $p[0].','.$p[1], self::hull($points))), 'region' => $region];
        }

        return $shapes;
    }

    /**
     * Convex hull (monotone chain).
     *
     * @param  list<array{0: int, 1: int}>  $points
     * @return list<array{0: int, 1: int}>
     */
    private static function hull(array $points): array
    {
        sort($points);
        if (count($points) < 3) {
            return $points;
        }
        $cross = fn ($o, $a, $b) => ($a[0] - $o[0]) * ($b[1] - $o[1]) - ($a[1] - $o[1]) * ($b[0] - $o[0]);
        $lower = $upper = [];
        foreach ($points as $p) {
            while (count($lower) >= 2 && $cross($lower[count($lower) - 2], $lower[count($lower) - 1], $p) <= 0) {
                array_pop($lower);
            }
            $lower[] = $p;
        }
        foreach (array_reverse($points) as $p) {
            while (count($upper) >= 2 && $cross($upper[count($upper) - 2], $upper[count($upper) - 1], $p) <= 0) {
                array_pop($upper);
            }
            $upper[] = $p;
        }
        array_pop($lower);
        array_pop($upper);

        return array_merge($lower, $upper);
    }
}
