@php
    use App\Game\Pieces;
    $history = $state['history'] ?? [];
    $stats = $state['stats'] ?? [];
    $players = $state['players'];
    $total = count($state['owners']);
    // Chart geometry
    $W = 760; $H = 250; $ml = 40; $mr = 120; $mt = 14; $mb = 30;
    $pw = $W - $ml - $mr; $ph = $H - $mt - $mb;
    $rounds = array_column($history, 'round');
    $minR = $rounds ? min($rounds) : 1; $maxR = $rounds ? max($rounds) : 1;
    $sx = fn ($r) => $ml + ($maxR === $minR ? $pw / 2 : ($r - $minR) / ($maxR - $minR) * $pw);
    $sy = fn ($n) => $mt + $ph - $n / max(1, $total) * $ph;
    $yTicks = array_unique([0, (int) round($total / 2), $total]);
    $xStep = max(1, (int) ceil(($maxR - $minR) / 8));
    // End labels: final y per player, pushed apart so they never overlap.
    // Only players still holding land get an end label; the legend names everyone.
    $ends = [];
    foreach ($players as $i => $pl) {
        $last = $history ? end($history)['territories'][$i] ?? 0 : 0;
        if ($last > 0) {
            $ends[] = ['seat' => $i, 'y' => $sy($last), 'n' => $last];
        }
    }
    usort($ends, fn ($a, $b) => $a['y'] <=> $b['y']);
    foreach ($ends as $k => &$end) {
        $end['ly'] = $k === 0 ? $end['y'] : max($end['y'], $ends[$k - 1]['ly'] + 15);
    }
    unset($end);
    // If the stack runs off the bottom, slide it back up.
    $overflow = $ends ? end($ends)['ly'] - ($mt + $ph) : 0;
    if ($overflow > 0) {
        foreach ($ends as &$end) {
            $end['ly'] -= $overflow;
        }
        unset($end);
    }
@endphp

<div class="report">
    @if (count($history) >= 2)
        <figure class="chart" id="territory-chart" data-history='@json($history)' data-names='@json(array_column($players, 'name'))'>
            <figcaption>Territories held, by round</figcaption>
            <div class="legend" aria-hidden="true">
                @foreach ($players as $i => $pl)<span>{!! Pieces::icon($i, 12) !!} {{ $pl['name'] }}</span>@endforeach
            </div>
            <svg class="plot" viewBox="0 0 {{ $W }} {{ $H }}" role="img" aria-label="Line chart of territories held by each player per round; the table below has the final figures.">
                @foreach ($yTicks as $t)
                    <line class="grid" x1="{{ $ml }}" x2="{{ $ml + $pw }}" y1="{{ $sy($t) }}" y2="{{ $sy($t) }}" />
                    <text class="tick" x="{{ $ml - 8 }}" y="{{ $sy($t) }}" text-anchor="end" dominant-baseline="central">{{ $t }}</text>
                @endforeach
                @for ($r = $minR; $r <= $maxR; $r += $xStep)
                    <text class="tick" x="{{ $sx($r) }}" y="{{ $H - 8 }}" text-anchor="middle">{{ $r }}</text>
                @endfor
                @foreach ($players as $i => $pl)
                    <polyline class="series" stroke="{{ Pieces::color($i) }}"
                        points="{{ implode(' ', array_map(fn ($h) => round($sx($h['round']), 1).','.round($sy($h['territories'][$i] ?? 0), 1), $history)) }}" />
                @endforeach
                @foreach ($ends as $e)
                    {!! Pieces::svg($e['seat'], $sx($maxR), $e['y'], 5, 'mark') !!}
                    <text class="end-label" x="{{ $sx($maxR) + 12 }}" y="{{ $e['ly'] }}" dominant-baseline="central">{{ \Illuminate\Support\Str::limit($players[$e['seat']]['name'], 13) }} · {{ $e['n'] }}</text>
                @endforeach
                <line class="crosshair" y1="{{ $mt }}" y2="{{ $mt + $ph }}" x1="-10" x2="-10" />
                <rect class="hit" x="{{ $ml }}" y="{{ $mt }}" width="{{ $pw }}" height="{{ $ph }}" data-ml="{{ $ml }}" data-pw="{{ $pw }}" data-min="{{ $minR }}" data-max="{{ $maxR }}" />
            </svg>
            <div class="tooltip" role="status" hidden></div>
        </figure>
    @endif

    <table class="stats">
        <thead><tr><th>Player</th><th>Territories</th><th>Battles</th><th>Conquered</th><th>Destroyed</th><th>Lost</th><th>Status</th></tr></thead>
        <tbody>
            @foreach ($players as $i => $pl)
                <tr class="{{ $pl['alive'] ? '' : 'out' }}">
                    <td><span class="who">{!! Pieces::icon($i, 12) !!} {{ $pl['name'] }}{{ $state['winner'] === $i ? ' 🏆' : '' }}</span></td>
                    <td>{{ count($engine->territoriesOf($i)) }}</td>
                    <td>{{ $stats[$i]['battles'] ?? 0 }}</td>
                    <td>{{ $stats[$i]['conquered'] ?? 0 }}</td>
                    <td>{{ $stats[$i]['destroyed'] ?? 0 }}</td>
                    <td>{{ $stats[$i]['lost'] ?? 0 }}</td>
                    <td>{{ $state['winner'] === $i ? 'Victor' : ($pl['alive'] ? 'In the field' : 'Out'.(isset($stats[$i]['out_round']) ? ' · round '.$stats[$i]['out_round'] : '')) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

@once
<style>
    .report { margin-top: 10px; }
    .chart { position: relative; margin: 0 0 14px; }
    .chart figcaption { font-weight: 700; font-size: 14px; margin-bottom: 6px; }
    .chart { max-width: 860px; }
    .chart svg.plot { width: 100%; height: auto; display: block; }
    .chart .legend { display: flex; flex-wrap: wrap; gap: 4px 14px; font-size: 13px; color: #d6d7ce; margin-bottom: 6px; }
    .chart .legend span { display: inline-flex; align-items: center; gap: 6px; }
    .chart .grid { stroke: #ffffff14; stroke-width: 1; }
    .chart .tick { fill: #92978d; font-size: 11px; }
    .chart .series { fill: none; stroke-width: 2; stroke-linejoin: round; stroke-linecap: round; }
    .chart .mark { stroke: #171d19; stroke-width: 2; }
    .chart .end-label { fill: #d6d7ce; font-size: 12px; }
    .chart .crosshair { stroke: #ffffff55; stroke-width: 1; }
    .chart .hit { fill: transparent; cursor: crosshair; }
    .chart .tooltip { position: absolute; pointer-events: none; background: #0e130f; border: 1px solid #ffffff2a; border-radius: 8px; padding: 8px 10px; font-size: 12px; color: #f0eee3; box-shadow: 0 8px 24px #0006; white-space: nowrap; }
    .chart .tooltip div { display: flex; align-items: center; gap: 6px; }
    .stats { width: 100%; border-collapse: collapse; font-size: 13px; }
    .stats th, .stats td { padding: 6px 8px; text-align: right; border-bottom: 1px solid #ffffff12; font-variant-numeric: tabular-nums; }
    .stats th:first-child, .stats td:first-child { text-align: left; }
    .stats th { color: #92978d; font-weight: 600; }
    .stats .who { display: inline-flex; align-items: center; gap: 6px; }
    .stats tr.out td { color: #7d8278; }
</style>
<script>
    document.querySelectorAll('#territory-chart').forEach(fig => {
        const history = JSON.parse(fig.dataset.history), names = JSON.parse(fig.dataset.names);
        const svg = fig.querySelector('svg'), hit = fig.querySelector('.hit'), cross = fig.querySelector('.crosshair'), tip = fig.querySelector('.tooltip');
        const icons = [...fig.querySelectorAll('.legend span svg')].map(s => s.outerHTML);
        const ml = +hit.dataset.ml, pw = +hit.dataset.pw, min = +hit.dataset.min, max = +hit.dataset.max;
        const show = evt => {
            const pt = svg.createSVGPoint(); pt.x = evt.clientX; pt.y = evt.clientY;
            const x = pt.matrixTransform(svg.getScreenCTM().inverse()).x;
            const round = max === min ? min : min + Math.round((x - ml) / pw * (max - min));
            const row = history.reduce((best, h) => Math.abs(h.round - round) < Math.abs(best.round - round) ? h : best, history[0]);
            const cx = ml + (max === min ? pw / 2 : (row.round - min) / (max - min) * pw);
            cross.setAttribute('x1', cx); cross.setAttribute('x2', cx);
            const order = row.territories.map((n, i) => [n, i]).sort((a, b) => b[0] - a[0]);
            tip.innerHTML = `<b>Round ${row.round}</b>` + order.map(([n, i]) => `<div>${icons[i]} ${names[i].replace(/[<>&]/g, '')}: ${n}</div>`).join('');
            tip.hidden = false;
            const box = fig.getBoundingClientRect(), screenX = evt.clientX - box.left;
            tip.style.left = Math.min(screenX + 14, box.width - tip.offsetWidth - 4) + 'px';
            tip.style.top = (evt.clientY - box.top - tip.offsetHeight - 12) + 'px';
        };
        hit.addEventListener('pointermove', show);
        hit.addEventListener('pointerleave', () => { tip.hidden = true; cross.setAttribute('x1', -10); cross.setAttribute('x2', -10); });
    });
</script>
@endonce
