<?php

namespace App\Game;

/**
 * Card artwork: an inline SVG per card with the unit emblem, the territory's
 * name and region colour, and a minimap pin showing where it is.
 */
final class Cards
{
    private const W = 120;

    private const H = 168;

    /** Hand-drawn emblems on a 60×60 canvas. */
    private const EMBLEMS = [
        // Soldier: helmet, head, body, rifle.
        'infantry' => '<path d="M20 16 Q30 4 40 16 Z"/><circle cx="30" cy="21" r="6"/><path d="M18 52 L21 31 Q30 26 39 31 L42 52 Z"/><rect x="43" y="10" width="3" height="40" rx="1.5"/>',
        // Horse head with mane.
        'cavalry' => '<path d="M16 52 L22 30 Q22 12 36 8 L40 4 L42 10 Q52 16 50 30 L44 30 Q40 24 36 28 L38 52 Z"/><circle cx="40" cy="15" r="2" class="eye"/>',
        // Cannon on a wheel.
        'artillery' => '<rect x="10" y="22" width="40" height="11" rx="5" transform="rotate(-18 30 28)"/><circle cx="25" cy="40" r="11"/><circle cx="25" cy="40" r="4" class="eye"/><rect x="8" y="49" width="40" height="4" rx="2"/>',
        // Star.
        'wild' => '<path d="M30 4 L37 22 L56 23 L41 35 L46 54 L30 43 L14 54 L19 35 L4 23 L23 22 Z"/>',
    ];

    private const TINTS = ['infantry' => '#7fb069', 'cavalry' => '#d3a45a', 'artillery' => '#c0533f', 'wild' => '#c4b5fd'];

    public static function svg(array $card, Map $map, ?string $badge = null): string
    {
        $symbol = $card['symbol'];
        $tint = self::TINTS[$symbol] ?? '#999';
        $territory = $card['territory'] ? $map->territories[$card['territory']] : null;
        $band = $territory ? $map->regions[$territory['region']]['color'] : $tint;
        $title = ucfirst($symbol).($territory ? ' · '.$territory['name'] : '');

        $out = sprintf('<svg class="card-art" viewBox="0 0 %d %d" role="img" aria-label="%s">', self::W, self::H, e($title));
        $out .= '<title>'.e($title).'</title>';
        $out .= sprintf('<rect x="2" y="2" width="%d" height="%d" rx="10" fill="#f3ead2" stroke="#3b3424" stroke-width="3"/>', self::W - 4, self::H - 4);
        $out .= sprintf('<rect x="8" y="8" width="%d" height="%d" rx="6" fill="none" stroke="%s" stroke-width="1.5" stroke-dasharray="3 3"/>', self::W - 16, self::H - 16, '#8a7b55');
        $out .= sprintf('<rect x="8" y="8" width="%d" height="22" rx="6" fill="%s"/>', self::W - 16, $band);
        $out .= sprintf('<text x="%d" y="24" text-anchor="middle" font-size="11" font-weight="800" fill="#10140f" letter-spacing="1">%s</text>', self::W / 2, e(strtoupper($symbol)));
        $out .= sprintf('<circle cx="%d" cy="68" r="32" fill="%s" opacity=".22"/>', self::W / 2, $tint);
        $out .= sprintf('<g transform="translate(%d 38)" fill="#2b2618">%s</g>', self::W / 2 - 30, self::EMBLEMS[$symbol] ?? '');

        if ($territory) {
            $out .= sprintf('<text x="%d" y="118" text-anchor="middle" font-size="%d" font-weight="700" fill="#2b2618">%s</text>',
                self::W / 2, mb_strlen($territory['name']) > 14 ? 9 : 11, e($territory['name']));
            $out .= self::minimap($map, $territory, $band);
        } else {
            $out .= sprintf('<text x="%d" y="122" text-anchor="middle" font-size="11" font-weight="700" fill="#2b2618">Any unit</text>', self::W / 2);
            $out .= sprintf('<text x="%d" y="138" text-anchor="middle" font-size="9" fill="#5a5038">completes any set</text>', self::W / 2);
        }
        if ($badge) {
            $out .= sprintf('<rect x="%d" y="34" width="28" height="16" rx="8" fill="#10140f"/><text x="%d" y="46" text-anchor="middle" font-size="10" font-weight="800" fill="#f1d991">%s</text>',
                self::W - 40, self::W - 26, e($badge));
        }

        return $out.'</svg>';
    }

    /** Every territory as a dot, the card's one pinned. */
    private static function minimap(Map $map, array $territory, string $band): string
    {
        [$x0, $y0, $w, $h] = [16, 126, self::W - 32, 30];
        $sx = fn ($x) => round($x0 + $x / $map->width * $w, 1);
        $sy = fn ($y) => round($y0 + $y / $map->height * $h, 1);
        $out = sprintf('<rect x="%d" y="%d" width="%d" height="%d" rx="3" fill="#2b261814"/>', $x0 - 2, $y0 - 2, $w + 4, $h + 4);
        foreach ($map->territories as $t) {
            $out .= sprintf('<circle cx="%s" cy="%s" r="1.1" fill="#8a7b55"/>', $sx($t['x']), $sy($t['y']));
        }

        return $out.sprintf('<circle cx="%s" cy="%s" r="3.2" fill="%s" stroke="#10140f" stroke-width="1.2"/>', $sx($territory['x']), $sy($territory['y']), $band);
    }

    /** A die face with pips. */
    public static function die(int $value, string $fill): string
    {
        $pips = [1 => [[2, 2]], 2 => [[1, 1], [3, 3]], 3 => [[1, 1], [2, 2], [3, 3]], 4 => [[1, 1], [3, 1], [1, 3], [3, 3]],
            5 => [[1, 1], [3, 1], [2, 2], [1, 3], [3, 3]], 6 => [[1, 1], [3, 1], [1, 2], [3, 2], [1, 3], [3, 3]]][$value] ?? [];
        $out = sprintf('<svg class="die" viewBox="0 0 40 40" role="img" aria-label="%d"><rect x="2" y="2" width="36" height="36" rx="8" fill="%s" stroke="#0006" stroke-width="2"/>', $value, $fill);
        foreach ($pips as [$cx, $cy]) {
            $out .= sprintf('<circle cx="%d" cy="%d" r="3.6" fill="#fff"/>', $cx * 10, $cy * 10);
        }

        return $out.'</svg>';
    }
}
