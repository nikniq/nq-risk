<?php

namespace App\Game;

/**
 * How each seat looks on the board. Colour and shape both identify a player,
 * so ownership never relies on colour alone (validated for colour-vision
 * deficiency against the board's dark surfaces).
 */
final class Pieces
{
    /** Gold, orange, deep blue, aqua, lavender. */
    public const COLORS = ['#f5d76e', '#e76624', '#1b64be', '#00a888', '#c4b5fd'];

    /** Text ink with readable contrast on each colour. */
    public const INKS = ['#1a1608', '#1a0d05', '#ffffff', '#04120e', '#130f24'];

    public const SHAPES = ['circle', 'square', 'diamond', 'hexagon', 'pentagon'];

    public static function color(int $seat): string
    {
        return self::COLORS[$seat % count(self::COLORS)];
    }

    public static function ink(int $seat): string
    {
        return self::INKS[$seat % count(self::INKS)];
    }

    /** SVG markup for a seat's piece centred on (x, y) with radius r. */
    public static function svg(int $seat, float $x, float $y, float $r, string $class = 'piece'): string
    {
        $fill = self::color($seat);
        $shape = self::SHAPES[$seat % count(self::SHAPES)];
        $attrs = sprintf('class="%s" fill="%s"', e($class), $fill);

        if ($shape === 'circle') {
            return sprintf('<circle cx="%s" cy="%s" r="%s" %s />', $x, $y, $r, $attrs);
        }
        if ($shape === 'square') {
            $s = $r * 1.75;

            return sprintf('<rect x="%s" y="%s" width="%s" height="%s" rx="%s" %s />', $x - $s / 2, $y - $s / 2, $s, $s, $r * .25, $attrs);
        }

        [$sides, $rot, $scale] = match ($shape) {
            'diamond' => [4, 0, 1.25],
            'hexagon' => [6, 30, 1.08],
            'pentagon' => [5, 0, 1.15],
        };
        $points = [];
        for ($i = 0; $i < $sides; $i++) {
            $a = deg2rad($rot - 90 + $i * 360 / $sides);
            $points[] = round($x + cos($a) * $r * $scale, 1).','.round($y + sin($a) * $r * $scale, 1);
        }

        return sprintf('<polygon points="%s" %s />', implode(' ', $points), $attrs);
    }

    /** A small standalone icon (legends, player lists). */
    public static function icon(int $seat, int $size = 14): string
    {
        $h = $size / 2;

        return sprintf('<svg width="%d" height="%d" viewBox="0 0 %d %d" aria-hidden="true" style="flex:none">%s</svg>',
            $size, $size, $size, $size, self::svg($seat, $h, $h, $h * .78, 'icon'));
    }
}
