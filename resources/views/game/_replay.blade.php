@php
    $frames = array_values(array_filter($state['history'] ?? [], fn ($h) => isset($h['owners'])));
    $ids = $map->ids();
@endphp
@if (count($frames) >= 2)
<section class="panel replay" style="margin-bottom:18px">
    <h3>Replay</h3>
    <svg viewBox="0 0 {{ $map->width }} {{ $map->height }}" class="replay-map" role="img" aria-label="Territory ownership by round">
        @foreach ($map->landShapes() as $shape)<polygon class="land {{ $shape['region'] ? 'island' : '' }}" points="{{ $shape['points'] }}" />@endforeach
        @foreach ($map->borders as [$a, $b])
            @php [$ta, $tb] = [$map->territories[$a], $map->territories[$b]]; @endphp
            @if (abs($ta['x'] - $tb['x']) <= $map->width / 2)<line x1="{{ $ta['x'] }}" y1="{{ $ta['y'] }}" x2="{{ $tb['x'] }}" y2="{{ $tb['y'] }}" />@endif
        @endforeach
        @foreach ($ids as $i => $id)
            <circle data-i="{{ $i }}" cx="{{ $map->territories[$id]['x'] }}" cy="{{ $map->territories[$id]['y'] }}" r="24"><title>{{ $map->territories[$id]['name'] }}</title></circle>
        @endforeach
    </svg>
    <div class="replay-controls">
        <button type="button" class="button btn-sm" id="replay-play" aria-label="Play replay">▶</button>
        <input type="range" id="replay-round" min="0" max="{{ count($frames) - 1 }}" value="0" aria-label="Round">
        <span class="small" id="replay-label" aria-live="polite"></span>
    </div>
    <div class="replay-legend small">
        @foreach ($state['players'] as $i => $pl)<span><i style="background: {{ !empty($pl['neutral']) ? '#8b8f86' : App\Game\Pieces::color($i) }}"></i>{{ $pl['name'] }}</span>@endforeach
    </div>
</section>
<script>
(() => {
    const frames = @json(array_map(fn ($f) => ['round' => $f['round'], 'owners' => $f['owners']], $frames));
    const colors = @json(array_map(fn ($i) => !empty($state['players'][$i]['neutral']) ? '#8b8f86' : App\Game\Pieces::color($i), array_keys($state['players'])));
    const names = @json(array_column($state['players'], 'name'));
    const dots = document.querySelectorAll('.replay-map circle');
    const slider = document.getElementById('replay-round'), label = document.getElementById('replay-label'), play = document.getElementById('replay-play');
    const show = n => {
        const f = frames[n], counts = {};
        dots.forEach(d => { const o = +f.owners[d.dataset.i]; d.setAttribute('fill', colors[o]); counts[o] = (counts[o] || 0) + 1; });
        const lead = Object.entries(counts).sort((a, b) => b[1] - a[1])[0];
        label.textContent = `Round ${f.round} · ${names[lead[0]]} leads with ${lead[1]} territories`;
    };
    let timer = null;
    const stop = () => { clearInterval(timer); timer = null; play.textContent = '▶'; play.setAttribute('aria-label', 'Play replay'); };
    play.addEventListener('click', () => {
        if (timer) return stop();
        if (+slider.value >= frames.length - 1) slider.value = 0;
        play.textContent = '❚❚'; play.setAttribute('aria-label', 'Pause replay');
        timer = setInterval(() => { if (+slider.value >= frames.length - 1) return stop(); slider.value = +slider.value + 1; show(+slider.value); }, 700);
    });
    slider.addEventListener('input', () => { stop(); show(+slider.value); });
    show(0);
})();
</script>
@endif
