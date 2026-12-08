@extends('layouts.app')

@section('title', 'Campaign #'.$game->id.' · '.config('app.name'))

@push('head')
<style>
    .game { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 20px; align-items: start; }
    .map { width: 100%; height: auto; border: 1px solid #ffffff1c; border-radius: 14px; background: #0c1220; }
    .map line { stroke: #ffffff30; stroke-width: 2; }
    .map .node { cursor: pointer; }
    .map .node circle { stroke: #0008; stroke-width: 3; }
    .map .node.sel-from circle { stroke: #fff; stroke-width: 4; }
    .map .node.sel-to circle { stroke: #ff6b57; stroke-width: 4; stroke-dasharray: 5 3; }
    .map.picking .node { opacity: .35; transition: opacity .15s; }
    .map.picking .node.target, .map.picking .node.sel-from, .map.picking .node.sel-to { opacity: 1; }
    .map .node.target circle:first-child { stroke: #fff8; stroke-width: 3; stroke-dasharray: 3 3; }
    .away { border-color: #d3b86e55; }
    .away ul { margin: 0; padding-left: 18px; font-size: 13px; color: #d6d7ce; max-height: 180px; overflow: auto; }
    .region-row { display: flex; justify-content: space-between; font-size: 13px; padding: 2px 0; }
    .map text { pointer-events: none; font-family: inherit; }
    .map .count { font-weight: 800; font-size: 15px; fill: #111; text-anchor: middle; dominant-baseline: central; }
    .map .label { font-size: 11px; fill: #d6d7ce; text-anchor: middle; }
    .map .region { font-size: 13px; font-weight: 700; letter-spacing: .18em; text-transform: uppercase; opacity: .55; }
    .panel { padding: 18px; border: 1px solid #ffffff1c; border-radius: 12px; background: #171d19e8; margin-bottom: 14px; }
    .panel h3 { margin: 0 0 10px; font-size: 15px; }
    .panel .field { margin: 10px 0; }
    .row { display: flex; gap: 8px; }
    .row > * { flex: 1; }
    .select, .panel input { width: 100%; padding: 9px 10px; border: 1px solid #ffffff25; border-radius: 7px; color: #f0eee3; background: #0e130f; font: inherit; }
    .panel .button { width: 100%; min-height: 40px; margin-top: 6px; }
    .player { display: flex; align-items: center; gap: 8px; font-size: 14px; padding: 3px 0; }
    .player.dead { opacity: .4; text-decoration: line-through; }
    .swatch { width: 12px; height: 12px; border-radius: 3px; }
    .log { max-height: 240px; overflow: auto; font-size: 13px; color: #b7b9ac; margin: 0; padding-left: 18px; }
    .dice { display: inline-block; min-width: 22px; padding: 2px 5px; margin: 1px; border-radius: 4px; text-align: center; font-weight: 800; }
    .dice.a { background: #c0533f; } .dice.d { background: #4f86c6; }
    .cardlist label { display: flex; gap: 8px; font-weight: 500; margin: 4px 0; }
    .cardlist input { width: auto; }
    @media (max-width: 900px) { .game { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
@php
    $me = 0;
    $phase = $state['phase'];
    $myTurn = $engine->isHumanTurn();
    $mine = $engine->territoriesOf($me);
    $name = fn ($id) => $map::TERRITORIES[$id]['name'];
    $hand = $state['players'][$me]['cards'];
@endphp

<div class="eyebrow">Campaign #{{ $game->id }} · Round {{ $state['round'] }} · {{ ucfirst($engine->difficulty()) }}</div>

@if ($state['winner'] !== null)
    <div class="{{ $state['winner'] === $me ? 'status' : 'errors' }}" style="margin: 12px 0">
        {{ $state['winner'] === $me ? 'Victory! The Shattered Realms are yours.' : $engine->name($state['winner']).' has conquered the realms. Defeat.' }}
        <a href="{{ route('game') }}">Back to lobby</a>
    </div>
@endif
@guest
    <p class="small" style="margin: 6px 0">Guest campaign · <a href="{{ route('register') }}">create an account</a> or <a href="{{ route('login') }}">sign in</a> to keep it.</p>
@endguest
@if ($errors->any())<div class="errors" style="margin: 12px 0"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<div class="game">
    <div>
        <svg class="map" id="map" viewBox="0 0 1000 620" role="img" aria-label="Campaign map">
            @foreach ($map::BORDERS as [$a, $b])
                <line x1="{{ $map::TERRITORIES[$a]['x'] }}" y1="{{ $map::TERRITORIES[$a]['y'] }}" x2="{{ $map::TERRITORIES[$b]['x'] }}" y2="{{ $map::TERRITORIES[$b]['y'] }}" />
            @endforeach
            @foreach ($map::REGIONS as $key => $region)
                @php
                    $ts = $map::regionTerritories($key);
                    $cx = array_sum(array_map(fn ($t) => $map::TERRITORIES[$t]['x'], $ts)) / count($ts);
                    $cy = min(array_map(fn ($t) => $map::TERRITORIES[$t]['y'], $ts)) - 34;
                @endphp
                <text class="region" x="{{ $cx }}" y="{{ max(18, $cy) }}" fill="{{ $region['color'] }}" text-anchor="middle">{{ $region['name'] }} +{{ $region['bonus'] }}</text>
            @endforeach
            @foreach ($map::TERRITORIES as $id => $t)
                @php $owner = $state['owners'][$id]; @endphp
                <g class="node" data-id="{{ $id }}" data-owner="{{ $owner }}" tabindex="0" role="button" aria-label="{{ $t['name'] }}, {{ $engine->name($owner) }}, {{ $state['armies'][$id] }} armies">
                    <circle cx="{{ $t['x'] }}" cy="{{ $t['y'] }}" r="22" fill="{{ $state['players'][$owner]['color'] }}" />
                    <circle cx="{{ $t['x'] }}" cy="{{ $t['y'] }}" r="27" fill="none" stroke="{{ $map::REGIONS[$t['region']]['color'] }}" stroke-width="3" style="stroke-dasharray:none" />
                    <text class="count" x="{{ $t['x'] }}" y="{{ $t['y'] }}">{{ $state['armies'][$id] }}</text>
                    <text class="label" x="{{ $t['x'] }}" y="{{ $t['y'] + 42 }}">{{ $t['name'] }}</text>
                </g>
            @endforeach
        </svg>
        <p class="small">Click one of your territories to select it as the source, then click a target. Selections fill the forms on the right.</p>
    </div>

    <aside>
        @php $away = $engine->sinceLastTurn(); @endphp
        @if ($myTurn && $away !== [] && $state['round'] > 1)
            <div class="panel away">
                <h3>While you were away</h3>
                <ul>@foreach ($away as $entry)<li>{{ $entry['text'] }}</li>@endforeach</ul>
            </div>
        @endif

        @if ($myTurn)
            <div class="panel">
                <h3>Your turn · {{ ucfirst($phase) }}</h3>

                @if ($phase === 'reinforce')
                    <p class="small" style="margin:0">Armies to place: <b>{{ $state['reserve'] }}</b></p>
                    <form method="POST" action="{{ route('games.act', $game) }}">
                        @csrf <input type="hidden" name="action" value="place">
                        <div class="row">
                            <select name="territory" class="select" data-pick="from">
                                @foreach ($mine as $id)<option value="{{ $id }}">{{ $name($id) }} ({{ $state['armies'][$id] }})</option>@endforeach
                            </select>
                            <input type="number" name="count" min="1" max="{{ $state['reserve'] }}" value="{{ $state['reserve'] }}" style="max-width:80px">
                        </div>
                        <button class="button primary" type="submit">Place armies</button>
                    </form>
                @elseif ($phase === 'attack')
                    <form method="POST" action="{{ route('games.act', $game) }}">
                        @csrf <input type="hidden" name="action" value="attack">
                        <div class="field"><label>From</label>
                            <select name="from" class="select" data-pick="from">
                                @foreach ($mine as $id) @if ($state['armies'][$id] > 1)<option value="{{ $id }}">{{ $name($id) }} ({{ $state['armies'][$id] }})</option>@endif @endforeach
                            </select>
                        </div>
                        <div class="field"><label>Target</label>
                            <select name="to" class="select" data-pick="to">
                                @foreach ($map::ids() as $id) @if ($state['owners'][$id] !== $me)<option value="{{ $id }}">{{ $name($id) }} ({{ $state['armies'][$id] }})</option>@endif @endforeach
                            </select>
                        </div>
                        <div class="row">
                            <select name="dice" class="select"><option value="3">3 dice</option><option value="2">2 dice</option><option value="1">1 die</option></select>
                            <label style="display:flex;align-items:center;gap:6px;margin:0"><input type="checkbox" name="blitz" value="1" style="width:auto"> Blitz</label>
                        </div>
                        <button class="button primary" type="submit">Attack</button>
                    </form>
                    <form method="POST" action="{{ route('games.act', $game) }}">
                        @csrf <input type="hidden" name="action" value="end_attack">
                        <button class="button" type="submit">Stop attacking → fortify</button>
                    </form>
                @elseif ($phase === 'occupy')
                    @php $pending = $state['pending']; $max = $state['armies'][$pending['from']] - 1; @endphp
                    <p class="small" style="margin:0">You took <b>{{ $name($pending['to']) }}</b>! Move armies in from {{ $name($pending['from']) }}.</p>
                    <form method="POST" action="{{ route('games.act', $game) }}">
                        @csrf <input type="hidden" name="action" value="occupy">
                        <input type="number" name="count" min="{{ $pending['min'] }}" max="{{ $max }}" value="{{ $max }}">
                        <button class="button primary" type="submit">Move in</button>
                    </form>
                @elseif ($phase === 'fortify')
                    <form method="POST" action="{{ route('games.act', $game) }}">
                        @csrf <input type="hidden" name="action" value="fortify">
                        <div class="field"><label>From</label>
                            <select name="from" class="select" data-pick="from">
                                @foreach ($mine as $id) @if ($state['armies'][$id] > 1)<option value="{{ $id }}">{{ $name($id) }} ({{ $state['armies'][$id] }})</option>@endif @endforeach
                            </select>
                        </div>
                        <div class="field"><label>To</label>
                            <select name="to" class="select" data-pick="to">
                                @foreach ($mine as $id)<option value="{{ $id }}">{{ $name($id) }} ({{ $state['armies'][$id] }})</option>@endforeach
                            </select>
                        </div>
                        <input type="number" name="count" min="1" value="1">
                        <button class="button primary" type="submit">Fortify &amp; end turn</button>
                    </form>
                @endif

                @if (in_array($phase, ['attack', 'fortify']))
                    <form method="POST" action="{{ route('games.act', $game) }}">
                        @csrf <input type="hidden" name="action" value="end_turn">
                        <button class="button" type="submit">End turn</button>
                    </form>
                @endif
            </div>
        @endif

        @if ($state['last_roll'])
            @php $r = $state['last_roll']; @endphp
            <div class="panel">
                <h3>Last battle: {{ $name($r['from']) }} → {{ $name($r['to']) }}</h3>
                @foreach ($r['attack'] as $d)<span class="dice a">{{ $d }}</span>@endforeach vs
                @foreach ($r['defend'] as $d)<span class="dice d">{{ $d }}</span>@endforeach
                <div class="small">Attacker lost {{ $r['lost_attacker'] }}, defender lost {{ $r['lost_defender'] }}.</div>
            </div>
        @endif

        <div class="panel">
            <h3>Players</h3>
            @foreach ($state['players'] as $i => $pl)
                <div class="player {{ $pl['alive'] ? '' : 'dead' }}">
                    <span class="swatch" style="background: {{ $pl['color'] }}"></span>
                    <span>{{ $pl['name'] }}{{ $i === $state['turn'] && $state['winner'] === null ? ' ◂' : '' }}</span>
                    <span class="small" style="margin-left:auto">{{ count($engine->territoriesOf($i)) }} terr · {{ count($pl['cards']) }} cards</span>
                </div>
            @endforeach
        </div>

        <div class="panel">
            <h3>Regions</h3>
            @foreach ($engine->regionOwners() as $key => $holder)
                <div class="region-row">
                    <span style="color: {{ $map::REGIONS[$key]['color'] }}">{{ $map::REGIONS[$key]['name'] }} (+{{ $map::REGIONS[$key]['bonus'] }})</span>
                    <span class="small">{{ $holder === null ? 'contested' : $engine->name($holder) }}</span>
                </div>
            @endforeach
        </div>

        <div class="panel">
            <h3>Your cards ({{ count($hand) }}) · next set = {{ $engine->tradeValue() }}</h3>
            @if ($hand === [])
                <span class="small">Conquer a territory to earn a card.</span>
            @else
                <form method="POST" action="{{ route('games.act', $game) }}" class="cardlist">
                    @csrf <input type="hidden" name="action" value="trade">
                    @foreach ($hand as $i => $card)
                        <label><input type="checkbox" name="cards[]" value="{{ $i }}"> {{ ucfirst($card['symbol']) }}{{ $card['territory'] ? ' · '.$name($card['territory']) : '' }}</label>
                    @endforeach
                    @if ($myTurn && $phase === 'reinforce')<button class="button" type="submit">Trade 3 cards</button>@endif
                </form>
            @endif
        </div>

        <div class="panel">
            <h3>Dispatches</h3>
            <ol class="log" reversed>
                @foreach ($state['log'] as $entry)<li>{{ $entry['text'] }}</li>@endforeach
            </ol>
        </div>

        <form method="POST" action="{{ route('games.destroy', $game) }}" onsubmit="return confirm('Abandon this campaign?')">
            @csrf @method('DELETE')
            <button class="button" type="submit" style="width:100%">{{ $state['winner'] === null ? 'Abandon campaign' : 'Delete campaign' }}</button>
        </form>
    </aside>
</div>

<script>
    window.board = @json($board);
    (() => {
        const { phase, owners, adjacency, connected } = window.board;
        const map = document.getElementById('map');
        const fromSelect = document.querySelector('select[data-pick="from"]');
        const toSelect = document.querySelector('select[data-pick="to"]');
        const node = id => document.querySelector(`.node[data-id="${id}"]`);
        const mark = (cls, id) => {
            document.querySelectorAll(`.node.${cls}`).forEach(n => n.classList.remove(cls));
            if (id) node(id)?.classList.add(cls);
        };

        // Legal destinations for the chosen source in the current phase.
        const targetsFor = from => {
            if (phase === 'attack') return adjacency[from].filter(t => owners[t] !== 0);
            if (phase === 'fortify') return connected[from] || [];
            return [];
        };

        const setFrom = id => {
            if (!fromSelect || ![...fromSelect.options].some(o => o.value === id)) return false;
            fromSelect.value = id;
            mark('sel-from', id);
            if (!toSelect) return true;

            const targets = targetsFor(id);
            document.querySelectorAll('.node.target').forEach(n => n.classList.remove('target'));
            targets.forEach(t => node(t)?.classList.add('target'));
            map.classList.toggle('picking', true);

            let firstValid = null;
            [...toSelect.options].forEach(o => {
                o.hidden = o.disabled = !targets.includes(o.value);
                if (!o.disabled && firstValid === null) firstValid = o.value;
            });
            if (toSelect.selectedOptions[0]?.disabled || !toSelect.value) toSelect.value = firstValid ?? '';
            mark('sel-to', toSelect.value);
            toSelect.closest('form').querySelector('button[type=submit]').disabled = firstValid === null;
            return true;
        };

        const setTo = id => {
            const option = toSelect && [...toSelect.options].find(o => o.value === id && !o.disabled);
            if (!option) return false;
            toSelect.value = id;
            mark('sel-to', id);
            return true;
        };

        document.querySelectorAll('.node').forEach(n => {
            const choose = () => {
                const id = n.dataset.id;
                // A legal target wins; otherwise an own territory becomes the new source.
                if (fromSelect && fromSelect.value !== id && setTo(id)) return;
                setFrom(id);
            };
            n.addEventListener('click', choose);
            n.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); choose(); } });
        });
        fromSelect?.addEventListener('change', () => setFrom(fromSelect.value));
        toSelect?.addEventListener('change', () => mark('sel-to', toSelect.value));
        if (fromSelect && toSelect) {
            [...fromSelect.options].forEach(o => { o.hidden = o.disabled = targetsFor(o.value).length === 0; });
            fromSelect.value = [...fromSelect.options].find(o => !o.disabled)?.value ?? '';
        }
        if (fromSelect?.value) setFrom(fromSelect.value);
        else if (toSelect) toSelect.closest('form').querySelector('button[type=submit]').disabled = true;
    })();
</script>
@endsection
