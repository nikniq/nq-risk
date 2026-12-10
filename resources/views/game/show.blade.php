@extends('layouts.app')

@section('title', 'Campaign #'.$game->id.' · '.config('app.name'))

@push('head')
<style>
    .shell { width: min(1680px, calc(100% - 40px)); }
    .game { display: grid; grid-template-columns: minmax(0, 1fr) 300px; gap: 20px; align-items: start; }
    .map { width: 100%; height: auto; border: 1px solid #ffffff1c; border-radius: 14px; background: radial-gradient(ellipse at 50% 40%, #16304a, #0b1826 75%); }
    .map .land { filter: drop-shadow(0 6px 10px #0009); fill: #2a3b2e; stroke: #4c6650; stroke-width: 2; stroke-linejoin: round; }
    .map .land.island { stroke: #2a3b2e; stroke-width: 150; }
    .map .grid { stroke: #ffffff0d; stroke-width: 1; }
    .map line.border { stroke: #f0eee355; stroke-width: 2.5; }
    .map line.sea { stroke: #9cc3e855; stroke-width: 2.5; stroke-dasharray: 8 7; }
    .map .node { cursor: pointer; }
    .map .piece { stroke: #0009; stroke-width: 3; stroke-linejoin: round; }
    .map .node.sel-from .piece { stroke: #fff; stroke-width: 5; }
    .map .node.sel-to .piece { stroke: #ff6b57; stroke-width: 5; stroke-dasharray: 6 4; }
    .map.picking .node { opacity: .35; transition: opacity .15s; }
    .map.picking .node.target, .map.picking .node.sel-from, .map.picking .node.sel-to { opacity: 1; }
    .map .node.target .piece { stroke: #fff; stroke-width: 3; stroke-dasharray: 4 3; }
    .away { border-color: #d3b86e55; }
    .away ul { margin: 0; padding-left: 18px; font-size: 13px; color: #d6d7ce; max-height: 180px; overflow: auto; }
    .js .no-js, .js-only { display: none; } .js .js-only { display: block; }
    .queue { margin: 8px 0; padding-left: 18px; font-size: 14px; }
    .quick .button { min-height: 32px; font-size: 13px; margin-top: 6px; }
    .odds { margin: 8px 0 2px; font-size: 14px; color: #d6d7ce; min-height: 20px; }
    .odds b { color: #f1d991; }
    .die-wrap { display: inline-block; }
    .die-wrap.lost { opacity: .45; filter: grayscale(.6); }
    .battle-panel.rolling .die-wrap { animation: tumble .55s cubic-bezier(.2, .9, .3, 1.2) both; animation-delay: calc(var(--i) * 70ms); }
    @keyframes tumble { 0% { transform: translateY(-14px) rotate(-260deg) scale(.5); opacity: 0; } 100% { transform: none; } }
    @media (prefers-reduced-motion: reduce) { .battle-panel.rolling .die-wrap, .map .node.battle .ring { animation: none; } }
    .replay-map { width: 100%; height: auto; border-radius: 10px; background: #0b1826; }
    .replay-map .land { fill: #2a3b2e; stroke: #4c6650; stroke-width: 2; }
    .replay-map .land.island { stroke: #2a3b2e; stroke-width: 150; }
    .replay-map line { stroke: #f0eee333; stroke-width: 2; }
    .replay-map circle { stroke: #0b1826; stroke-width: 4; transition: fill .35s; }
    .replay-controls { display: flex; align-items: center; gap: 12px; margin-top: 10px; }
    .replay-controls input[type=range] { flex: 1 1 auto; width: auto; min-width: 0; padding: 0; border: 0; background: none; accent-color: #d3b86e; }
    .panel .replay-controls .button { flex: 0 0 48px; width: 48px; margin: 0; padding: 0; }
    .replay-controls .small { flex: 0 1 280px; }
    .replay-legend { display: flex; gap: 14px; flex-wrap: wrap; margin-top: 8px; }
    .replay-legend i { display: inline-block; width: 10px; height: 10px; border-radius: 50%; margin-right: 6px; }
    .mission { border-color: #c4b5fd55; }
    .chat-log { list-style: none; margin: 0 0 10px; padding: 0; max-height: 220px; overflow: auto; font-size: 13px; }
    .chat-log li { padding: 4px 0; color: #d6d7ce; overflow-wrap: anywhere; }
    .chat-log li b { margin-right: 4px; }
    .chat-log li time { color: #838a7e; font-size: 11px; margin-left: 4px; }
    .chat-form { display: flex; gap: 6px; }
    .chat-form input { flex: 1; padding: 8px 10px; }
    .panel .chat-form .button { width: auto; margin: 0; flex: 0 0 auto; }
    .map .node.goal .ring { stroke: #c4b5fd !important; stroke-width: 5; stroke-dasharray: 3 5; }
    .map.goals-off .node.goal .ring { stroke: none !important; }
    .bar { height: 8px; border-radius: 99px; background: #ffffff14; overflow: hidden; }
    .bar span { display: block; height: 100%; background: #c4b5fd; border-radius: 99px; }
    .map .capital { stroke: #0b1826; stroke-width: 2.5; paint-order: stroke; pointer-events: none; }
    .map .node.neutral .piece { fill: #8b8f86; }
    .map .node.neutral .count { fill: #10140f; }
    .player.neutral svg * { fill: #8b8f86; }
    .map .node.fogged .piece { fill-opacity: .45; }
    .map .node.fogged .count { fill: #e8e6da; }
    .map .badge { font-size: 20px; font-weight: 800; fill: #f1d991; paint-order: stroke; stroke: #0b1826; stroke-width: 5px; pointer-events: none; }
    .map .node.battle .ring { stroke: #ff6b57 !important; stroke-width: 6; animation: pulse 1.2s ease-in-out 3; }
    @keyframes pulse { 50% { stroke-opacity: .2; } }
    .turnbar { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
    .turnbar .button { min-height: 34px; }
    .link-button { background: none; border: 0; color: #d3b86e; cursor: pointer; font: inherit; font-size: 12px; padding: 0 0 0 6px; }
    .region-row { display: flex; justify-content: space-between; font-size: 13px; padding: 2px 0; }
    .map text { pointer-events: none; font-family: inherit; }
    .map .count { font-weight: 800; font-size: 24px; text-anchor: middle; dominant-baseline: central; }
    .map .label { font-size: 19px; fill: #e8e6da; text-anchor: middle; paint-order: stroke; stroke: #0b1826; stroke-width: 4px; }
    .map .region { font-size: 30px; font-weight: 800; letter-spacing: .2em; text-transform: uppercase; opacity: .7; paint-order: stroke; stroke: #0b1826; stroke-width: 5px; }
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
    .hand { display: grid; grid-template-columns: repeat(auto-fill, minmax(78px, 1fr)); gap: 8px; }
    .tcard { position: relative; display: block; cursor: pointer; border-radius: 9px; transition: transform .12s, box-shadow .12s; }
    .tcard input { position: absolute; opacity: 0; pointer-events: none; }
    .card-art { display: block; width: 100%; height: auto; filter: drop-shadow(0 3px 4px #0008); }
    .card-art .eye { fill: #f3ead2; }
    .tcard:hover { transform: translateY(-3px); }
    .tcard:has(input:checked) { transform: translateY(-6px); box-shadow: 0 0 0 3px #f1d991; }
    .tcard:has(input:focus-visible) { outline: 2px solid #fff; outline-offset: 2px; }
    .die { width: 30px; height: 30px; vertical-align: middle; margin: 1px; }
    kbd { padding: 1px 6px; border: 1px solid #ffffff30; border-bottom-width: 2px; border-radius: 4px; font: 700 11px/1.4 ui-monospace, monospace; color: #f0eee3; }
    .button[disabled], .button.busy { opacity: .55; cursor: not-allowed; }
    .button.busy { cursor: progress; }
    @media (max-width: 900px) {
        .game { grid-template-columns: 1fr; }
        /* Keep pieces big enough to tap: the map scrolls sideways instead of shrinking. */
        .game > * { min-width: 0; }
        .map-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; border-radius: 14px; }
        .map { min-width: 960px; }
        /* Keep the move controls on screen while the map is in view. */
        .turn-panel { position: fixed; left: 10px; right: 10px; bottom: 10px; z-index: 20; max-height: 46vh; overflow: auto; margin: 0; box-shadow: 0 -10px 40px #000c; background: #171d19; border-color: #d3b86e66; }
        .turn-panel.collapsed > :not(h3) { display: none; }
        .turn-panel h3 { display: flex; justify-content: space-between; }
        body:has(.turn-panel) main { padding-bottom: 48vh; }
        body:has(.turn-panel.collapsed) main { padding-bottom: 90px; }
    }
    @media (min-width: 901px) { .collapse-toggle { display: none !important; } }
</style>
@endpush

@section('content')
@php
    $phase = $state['phase'];
    $myTurn = $engine->isHumanTurn() && $engine->current() === $me;
    $multi = $game->isMultiplayer();
    $seated = $multi ? $game->players->pluck('seat')->all() : [0];
    $mine = $engine->territoriesOf($me);
    $name = fn ($id) => $map->territories[$id]['name'];
    $hand = $state['players'][$me]['cards'];
    $visible = $engine->visibleTo($me);
    $seen = fn ($id) => $visible === null || isset($visible[$id]) ? $state['armies'][$id] : null;
    $capitals = $engine->capitals();
    $goals = $state['winner'] === null ? array_flip($engine->missionTargets($me)) : [];
@endphp

<div class="eyebrow">@isset($state['daily'])Daily challenge {{ $state['daily'] }} · @endisset Campaign #{{ $game->id }} · {{ $map->name }} · Round {{ $state['round'] }} · {{ ucfirst($engine->difficulty()) }}@if ($engine->hasRule('capitals')) · ★ Capitals @endif @if ($engine->hasRule('fog')) · Fog of war @endif @if ($engine->hasRule('neutral')) · Neutrals @endif @if ($engine->hasRule('missions')) · Missions @endif</div>

@if ($state['winner'] !== null)
    <div class="{{ $state['winner'] === $me ? 'status' : 'errors' }} turnbar" style="margin: 12px 0">
        <span>{{ $state['winner'] === $me ? 'Victory! The world is yours.' : $engine->name($state['winner']).' has conquered the world. Defeat.' }}
        <a href="{{ route('game') }}">Back to lobby</a></span>
        @include('game._rematch')
    </div>
    <section class="panel" style="margin-bottom: 18px">
        <h3>Campaign report</h3>
        @include('game._report')
    </section>
    @include('game._replay')
@endif
@guest
    <p class="small" style="margin: 6px 0">Guest campaign · <a href="{{ route('register') }}">create an account</a> or <a href="{{ route('login') }}">sign in</a> to keep it.</p>
@endguest
@php
    $limit = $multi ? (int) ($game->settings['turn_minutes'] ?? 0) : 0;
    $deadline = $limit ? ($state['turn_started_at'] ?? time()) + $limit * 60 : null;
    $eliminated = ! $state['players'][$me]['alive'] && $state['winner'] === null;
@endphp
@if ($eliminated)
    <div class="errors turnbar" style="margin: 12px 0"><span>You were eliminated{{ isset($state['stats'][$me]['out_round']) ? ' in round '.$state['stats'][$me]['out_round'] : '' }}. {{ $multi ? 'You can keep watching the campaign.' : '' }} <a href="{{ route('game') }}">Back to lobby</a></span>@include('game._rematch')</div>
    <section class="panel" style="margin-bottom: 18px"><h3>Campaign report</h3>@include('game._report')</section>
@elseif (! $myTurn && $state['winner'] === null && $game->status === 'active')
    <div class="status turnbar" style="margin: 12px 0" id="waiting">
        <span>Waiting for {{ $engine->name($state['turn']) }} to move… this page updates automatically.
            <button type="button" class="link-button js-notify" hidden>Notify me when it's my turn</button>
            @if ($deadline)<span class="small" data-deadline="{{ $deadline }}"></span>@endif
        </span>
        @if ($deadline)
            <form method="POST" action="{{ route('multi.skip', $game) }}" id="skip-form" hidden>
                @csrf <button class="button" type="submit">Let the AI play their turn</button>
            </form>
        @endif
    </div>
@elseif ($myTurn && $deadline)
    <div class="status turnbar" style="margin: 12px 0">Your turn. <span class="small" data-deadline="{{ $deadline }}"></span></div>
@endif
@if ($errors->any())<div class="errors" style="margin: 12px 0"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<div class="game">
    <div>
        <div class="map-wrap">
        <svg class="map" id="map" viewBox="0 0 {{ $map->width }} {{ $map->height }}" role="img" aria-label="{{ $map->name }} campaign map">
            @for ($gx = 0; $gx <= $map->width; $gx += 168)<line class="grid" x1="{{ $gx }}" y1="0" x2="{{ $gx }}" y2="{{ $map->height }}" />@endfor
            @for ($gy = 22; $gy <= $map->height; $gy += 168)<line class="grid" x1="0" y1="{{ $gy }}" x2="{{ $map->width }}" y2="{{ $gy }}" />@endfor
            @foreach ($map->landShapes() as $shape)
                <polygon class="land {{ $shape['region'] ? 'island' : '' }}" points="{{ $shape['points'] }}" />
            @endforeach
            @foreach ($map->borders as [$a, $b])
                @php
                    [$ta, $tb] = [$map->territories[$a], $map->territories[$b]];
                    $sea = $ta['region'] !== $tb['region'];
                @endphp
                @if (abs($ta['x'] - $tb['x']) > $map->width / 2)
                    {{-- Route across the date line: leave one edge, re-enter on the other. --}}
                    @php [$w, $e] = $ta['x'] < $tb['x'] ? [$ta, $tb] : [$tb, $ta]; $my = ($w['y'] + $e['y']) / 2; @endphp
                    <line class="sea" x1="{{ $w['x'] }}" y1="{{ $w['y'] }}" x2="0" y2="{{ $my }}" />
                    <line class="sea" x1="{{ $e['x'] }}" y1="{{ $e['y'] }}" x2="{{ $map->width }}" y2="{{ $my }}" />
                @else
                    <line class="{{ $sea ? 'sea' : 'border' }}" x1="{{ $ta['x'] }}" y1="{{ $ta['y'] }}" x2="{{ $tb['x'] }}" y2="{{ $tb['y'] }}" />
                @endif
            @endforeach
            @foreach ($map->regions as $key => $region)
                @php [$lx, $ly] = $map->regionLabel($key); @endphp
                <text class="region" x="{{ $lx }}" y="{{ $ly }}" fill="{{ $region['color'] }}" text-anchor="middle">{{ $region['name'] }} +{{ $region['bonus'] }}</text>
            @endforeach
            @foreach ($map->territories as $id => $t)
                @php $owner = $state['owners'][$id]; @endphp
                @php $count = $seen($id); $capitalOf = array_search($id, $capitals, true); @endphp
                <g class="node {{ $count === null ? 'fogged' : '' }} {{ $engine->isNeutral($owner) ? 'neutral' : '' }} {{ isset($goals[$id]) ? 'goal' : '' }}" data-id="{{ $id }}" data-owner="{{ $owner }}" data-x="{{ $t['x'] }}" data-y="{{ $t['y'] }}" tabindex="0" role="button" aria-label="{{ $t['name'] }}, {{ $engine->name($owner) }}, {{ $count ?? 'unknown' }} armies{{ $capitalOf !== false ? ', capital of '.$engine->name($capitalOf) : '' }}">
                    <title>{{ $t['name'] }} · {{ $map->regions[$t['region']]['name'] }} · {{ $engine->name($owner) }} · {{ $count ?? '?' }} armies{{ $capitalOf !== false ? ' · ★ capital of '.$engine->name($capitalOf) : '' }}</title>
                    <circle class="ring" cx="{{ $t['x'] }}" cy="{{ $t['y'] }}" r="35" fill="none" stroke="{{ $map->regions[$t['region']]['color'] }}" stroke-width="4" />
                    {!! App\Game\Pieces::svg($owner, $t['x'], $t['y'], 26) !!}
                    <text class="count" x="{{ $t['x'] }}" y="{{ $t['y'] }}" fill="{{ App\Game\Pieces::ink($owner) }}">{{ $count ?? '?' }}</text>
                    @if ($capitalOf !== false)
                        <path class="capital" transform="translate({{ $t['x'] + 26 }} {{ $t['y'] - 42 }}) scale(1.6)" fill="{{ App\Game\Pieces::color($capitalOf) }}" d="M0 -13 L3.8 -4.2 L13 -4 L5.9 2 L8.2 11 L0 6 L-8.2 11 L-5.9 2 L-13 -4 L-3.8 -4.2 Z" />
                    @endif
                    <text class="label" x="{{ $t['x'] }}" y="{{ $t['y'] + 52 }}">{{ $t['name'] }}</text>
                </g>
            @endforeach
        </svg>
        </div>
        <p class="small">
            @switch($myTurn ? $phase : 'wait')
                @case('reinforce') Click your territories to queue armies — Shift+click places everything left, Alt+click removes one. Then confirm. @break
                @case('attack') Click your territory, then a highlighted neighbour. Check the odds, then Attack once or Blitz. @break
                @case('occupy') Choose how many armies march into the conquered territory. @break
                @case('fortify') Click a territory to move from, then a highlighted connected territory. @break
                @default Waiting for the campaign to continue.
            @endswitch
        </p>
        <p class="small js-only" style="margin:4px 0"><button type="button" class="link-button" id="sound-toggle" aria-pressed="false" style="padding:0">🔇 Sound off</button></p>
        @if ($myTurn)
            <p class="small keys js-only">Keys: @if ($phase === 'attack')<kbd>A</kbd> attack once · <kbd>B</kbd> blitz · <kbd>F</kbd> stop attacking · @elseif ($phase === 'reinforce')<kbd>Enter</kbd> confirm · <kbd>R</kbd> reset · @elseif ($phase === 'occupy')<kbd>Enter</kbd> move in · @endif @if (in_array($phase, ['attack', 'fortify']))<kbd>E</kbd> end turn · @endif<kbd>Esc</kbd> clear selection</p>
        @endif
        @if ($state['winner'] === null && count($state['history'] ?? []) >= 2)
            <details class="panel">
                <summary style="cursor:pointer;font-weight:700">Campaign report — territories by round and battle stats</summary>
                @include('game._report')
            </details>
        @endif
    </div>

    <aside>
        @php $away = $engine->sinceLastTurn($me); @endphp
        @if ($myTurn && $away !== [] && $state['round'] > 1)
            <div class="panel away">
                <h3>While you were away</h3>
                <ul>@foreach ($away as $entry)<li>{{ $entry['text'] }}</li>@endforeach</ul>
            </div>
        @endif

        @if ($myTurn)
            <div class="panel turn-panel" id="turn-panel">
                <h3>Your turn · {{ ucfirst($phase) }} <button type="button" class="link-button js-only collapse-toggle" aria-expanded="true" aria-controls="turn-panel">hide</button></h3>

                @if ($phase === 'reinforce')
                    @php $bd = $engine->reinforcementBreakdown($me); @endphp
                    <p class="small" style="margin:0">Armies to place: <b id="reserve-left">{{ $state['reserve'] }}</b></p>
                    <p class="small" style="margin:4px 0 8px">{{ $bd['territories'] }} territories → {{ $bd['base'] }}@foreach ($bd['regions'] as $region => $bonus) · {{ $region }} +{{ $bonus }}@endforeach</p>
                    @if (count($hand) >= 5)<div class="errors" style="margin-bottom:8px">You hold {{ count($hand) }} cards — trade a set before placing.</div>@endif
                    <div id="queue" class="js-only">
                        <p class="small" style="margin:0">Tap your territories to add one army each. Use “all here” or −1 in the list, or Shift/Alt+click.</p>
                        <ul id="queue-list" class="queue"></ul>
                        <form method="POST" action="{{ route('games.act', $game) }}" id="queue-form">
                            @csrf <input type="hidden" name="action" value="place_many">
                            <div class="row">
                                <button class="button primary" type="submit" id="queue-confirm" data-key="enter" disabled>Confirm placement</button>
                                <button class="button" type="button" id="queue-reset" data-key="r" style="max-width:76px;flex:0 0 76px">Reset</button>
                            </div>
                        </form>
                    </div>
                    <form method="POST" action="{{ route('games.act', $game) }}" class="no-js">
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
                                @foreach ($map->ids() as $id) @if ($state['owners'][$id] !== $me)<option value="{{ $id }}">{{ $name($id) }} ({{ $seen($id) ?? '?' }})</option>@endif @endforeach
                            </select>
                        </div>
                        <select name="dice" class="select"><option value="3">Roll 3 dice</option><option value="2">Roll 2 dice</option><option value="1">Roll 1 die</option></select>
                        <div id="odds" class="odds"></div>
                        <div class="row">
                            <button class="button primary" type="submit" name="blitz" value="0" data-key="a">Attack once</button>
                            <button class="button primary" type="submit" name="blitz" value="1" data-key="b">Blitz</button>
                        </div>
                    </form>
                    <form method="POST" action="{{ route('games.act', $game) }}">
                        @csrf <input type="hidden" name="action" value="end_attack">
                        <button class="button" type="submit" data-key="f">Stop attacking → fortify</button>
                    </form>
                @elseif ($phase === 'occupy')
                    @php $pending = $state['pending']; $max = $state['armies'][$pending['from']] - 1; @endphp
                    <p class="small" style="margin:0">You took <b>{{ $name($pending['to']) }}</b>! Move armies in from {{ $name($pending['from']) }}.</p>
                    <form method="POST" action="{{ route('games.act', $game) }}">
                        @csrf <input type="hidden" name="action" value="occupy">
                        <input type="number" name="count" min="{{ $pending['min'] }}" max="{{ $max }}" value="{{ $max }}">
                        <div class="row quick"><button type="button" class="button" data-set="min">Min {{ $pending['min'] }}</button><button type="button" class="button" data-set="half">Half</button><button type="button" class="button" data-set="max">All {{ $max }}</button></div>
                        <button class="button primary" type="submit" data-key="enter">Move in</button>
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
                        <input type="number" name="count" min="1" value="1" id="fortify-count">
                        <div class="row quick"><button type="button" class="button" data-set="min">1</button><button type="button" class="button" data-set="half">Half</button><button type="button" class="button" data-set="max">Max</button></div>
                        <button class="button primary" type="submit">Fortify &amp; end turn</button>
                    </form>
                @endif

                @if (in_array($phase, ['attack', 'fortify']))
                    <form method="POST" action="{{ route('games.act', $game) }}">
                        @csrf <input type="hidden" name="action" value="end_turn">
                        <button class="button" type="submit" data-key="e">End turn</button>
                    </form>
                @endif
            </div>
        @endif

        @if ($state['last_roll'])
            @php $r = $state['last_roll']; @endphp
            @php $pairs = min(count($r['attack']), count($r['defend'])); @endphp
            <div class="panel battle-panel" data-roll="{{ $state['seq'] ?? 0 }}-{{ $r['from'] }}-{{ $r['to'] }}">
                <h3>Last battle: {{ $name($r['from']) }} → {{ $name($r['to']) }}</h3>
                @foreach ($r['attack'] as $i => $d)<span @class(['die-wrap', 'lost' => $i < $pairs && $d <= $r['defend'][$i]]) style="--i: {{ $i }}">{!! App\Game\Cards::die($d, '#c0533f') !!}</span>@endforeach <span class="small">vs</span>
                @foreach ($r['defend'] as $i => $d)<span @class(['die-wrap', 'lost' => $i < $pairs && $r['attack'][$i] > $d]) style="--i: {{ $i + 3 }}">{!! App\Game\Cards::die($d, '#4f86c6') !!}</span>@endforeach
                <div class="small">Attacker lost {{ $r['lost_attacker'] }}, defender lost {{ $r['lost_defender'] }}.</div>
            </div>
        @endif

        @if ($engine->hasRule('missions') && $engine->mission($me) && $state['winner'] === null)
            @php [$have, $need] = $engine->missionProgress($me); @endphp
            <div class="panel mission">
                <h3>🗝 Your secret mission</h3>
                <p class="small" style="margin:0 0 8px">{{ $engine->missionText($me) }}</p>
                <div class="bar" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $need }}" aria-valuenow="{{ $have }}" aria-label="Mission progress"><span style="width: {{ $need ? round($have / $need * 100) : 0 }}%"></span></div>
                <p class="small" style="margin:6px 0 0">{{ $have }} / {{ $need }} · Complete it to win at once. Rivals have missions too.</p>
                @if ($goals)<label class="small js-only" style="display:flex;gap:6px;align-items:center;margin-top:6px;font-weight:500"><input type="checkbox" id="show-goals" checked style="width:auto"> Mark targets on the map (dotted purple rings)</label>@endif
            </div>
        @endif
        @if ($engine->hasRule('missions') && $state['winner'] !== null)
            <div class="panel">
                <h3>Secret missions revealed</h3>
                @foreach ($state['missions'] ?? [] as $seat => $m)
                    <p class="small" style="margin:0 0 6px">{!! App\Game\Pieces::icon($seat, 12) !!} <b>{{ $engine->name($seat) }}</b>: {{ $engine->missionText($seat) }}</p>
                @endforeach
            </div>
        @endif

        @if ($engine->state['rules'] ?? [])
            <div class="panel">
                <h3>Campaign rules</h3>
                @if ($engine->hasRule('capitals'))
                    <p class="small" style="margin:0 0 8px">★ <b>Capitals:</b> hold every capital at once to win. Capitals are fortified (+1 on the defender's best die). Losing yours doesn't knock you out.</p>
                    @foreach ($capitals as $seat => $cap)
                        <div class="region-row"><span>{!! App\Game\Pieces::icon($seat, 12) !!} {{ $name($cap) }}</span><span class="small">{{ $state['owners'][$cap] === $seat ? 'held' : 'taken by '.$engine->name($state['owners'][$cap]) }}</span></div>
                    @endforeach
                @endif
                @if ($engine->hasRule('missions'))
                    <p class="small" style="margin:8px 0 0"><b>Secret missions:</b> every commander has a hidden goal. The first to complete theirs wins, as does conquering the world.</p>
                @endif
                @if ($engine->hasRule('neutral'))
                    <p class="small" style="margin:8px 0 0"><b>Neutral armies:</b> grey territories never attack or reinforce, but block the way.</p>
                @endif
                @if ($engine->hasRule('fog'))
                    <p class="small" style="margin:8px 0 0"><b>Fog of war:</b> you only see army counts on your territories and their neighbours.</p>
                @endif
            </div>
        @endif

        <div class="panel">
            <h3>Players</h3>
            @foreach ($state['players'] as $i => $pl)
                @if (! empty($pl['neutral']))
                    <div class="player neutral {{ $pl['alive'] ? '' : 'dead' }}">
                        {!! App\Game\Pieces::icon($i, 16) !!}
                        <span>Neutral <span class="small">· never moves</span></span>
                        <span class="small" style="margin-left:auto">{{ count($engine->territoriesOf($i)) }} terr</span>
                    </div>
                    @continue
                @endif
                <div class="player {{ $pl['alive'] ? '' : 'dead' }}">
                    {!! App\Game\Pieces::icon($i, 16) !!}
                    <span>{{ $pl['name'] }}{{ $i === $me ? ' (you)' : '' }}{{ $pl['ai'] ? ' · AI' : '' }}{{ $i === $state['turn'] && $state['winner'] === null ? ' ◂' : '' }}</span>
                    @if ($multi && $isHost && $i !== $me && ! $pl['ai'] && $pl['alive'] && $state['winner'] === null)
                        <form method="POST" action="{{ route('multi.ai', [$game, $i]) }}" onsubmit="return confirm('Hand {{ e($pl['name']) }}\'s seat to the AI?')">
                            @csrf <button class="link-button" type="submit" title="Hand this seat to the AI">→ AI</button>
                        </form>
                    @endif
                    <span class="small" style="margin-left:auto">{{ count($engine->territoriesOf($i)) }} terr · {{ count($pl['cards']) }} cards</span>
                </div>
            @endforeach
        </div>

        <div class="panel">
            <h3>Regions</h3>
            @foreach ($engine->regionOwners() as $key => $holder)
                <div class="region-row">
                    <span style="color: {{ $map->regions[$key]['color'] }}">{{ $map->regions[$key]['name'] }} (+{{ $map->regions[$key]['bonus'] }})</span>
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
                    <div class="hand">
                    @foreach ($hand as $i => $card)
                        <label class="tcard"><input type="checkbox" name="cards[]" value="{{ $i }}">{!! App\Game\Cards::svg($card, $map, $card['territory'] && $state['owners'][$card['territory']] === $me ? '+2' : null) !!}</label>
                    @endforeach
                    </div>
                    <p class="small" style="margin:6px 0 0">Sets: three alike, one of each, or any with a ★. <b>+2</b> marks territories you hold — trading it adds 2 armies there.</p>
                    @if ($myTurn && $phase === 'reinforce')<button class="button" type="submit">Trade selected</button>@endif
                </form>
                @if ($myTurn && $phase === 'reinforce' && $engine->findSet($me) !== null)
                    <form method="POST" action="{{ route('games.act', $game) }}">
                        @csrf <input type="hidden" name="action" value="trade_auto">
                        <button class="button primary" type="submit" style="width:100%;margin-top:6px">Trade best set (+{{ $engine->tradeValue() }})</button>
                    </form>
                @endif
            @endif
        </div>

        @if ($multi)
            <div class="panel chat" id="chat" data-me="{{ $me }}">
                <h3>Table talk</h3>
                <ol class="chat-log" id="chat-log" aria-live="polite"><li class="small chat-empty">No messages yet. Say hello, or propose a truce.</li></ol>
                <form id="chat-form" class="chat-form">
                    <input name="body" maxlength="300" placeholder="Message the table…" aria-label="Chat message" autocomplete="off" required>
                    <button class="button btn-sm" type="submit">Send</button>
                </form>
            </div>
        @endif

        <div class="panel">
            <h3>Dispatches</h3>
            <ol class="log" reversed>
                @foreach ($state['log'] as $entry)<li>{{ $entry['text'] }}</li>@endforeach
            </ol>
        </div>

        @if ($isHost)
            <form method="POST" action="{{ route('games.destroy', $game) }}" onsubmit="return confirm('{{ $multi ? 'End this campaign for every player?' : 'Abandon this campaign?' }}')">
                @csrf @method('DELETE')
                <button class="button" type="submit" style="width:100%">{{ $state['winner'] === null ? ($multi ? 'End campaign for everyone' : 'Abandon campaign') : 'Delete campaign' }}</button>
            </form>
        @else
            <form method="POST" action="{{ route('multi.leave', $game) }}" onsubmit="return confirm('Leave? The AI will take over your armies.')">
                @csrf <button class="button" type="submit" style="width:100%">Leave campaign</button>
            </form>
        @endif
    </aside>
</div>

<script>
    document.documentElement.classList.add('js');
    window.board = @json($board);
    (() => {
        const { me, phase, owners, adjacency, connected, armies, reserve, names, lastBattle, selection } = window.board;
        lastBattle?.forEach(id => document.querySelector(`.node[data-id="${id}"]`)?.classList.add('battle'));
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
            if (phase === 'attack') return adjacency[from].filter(t => owners[t] !== me);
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
            setSubmit(firstValid !== null);
            return true;
        };

        const setSubmit = enabled => toSelect?.closest('form').querySelectorAll('button[type=submit]').forEach(b => { b.disabled = !enabled; });

        const setTo = id => {
            const option = toSelect && [...toSelect.options].find(o => o.value === id && !o.disabled);
            if (!option) return false;
            toSelect.value = id;
            mark('sel-to', id);
            return true;
        };

        // ---- Reinforce: queue placements by clicking, confirm once.
        const queue = {};
        const queued = () => Object.values(queue).reduce((a, b) => a + b, 0);
        const renderQueue = () => {
            const list = document.getElementById('queue-list');
            if (!list) return;
            list.innerHTML = '';
            document.querySelectorAll('.map .badge').forEach(b => b.remove());
            const form = document.getElementById('queue-form');
            form.querySelectorAll('input[name^="placements"]').forEach(i => i.remove());
            Object.entries(queue).forEach(([id, n]) => {
                const li = document.createElement('li');
                li.innerHTML = `<span></span> <button type="button" class="link-button" data-q="minus">−1</button> <button type="button" class="link-button" data-q="all">all here</button>`;
                li.querySelector('span').textContent = `${names[id]} +${n}`;
                li.querySelector('[data-q=minus]').onclick = () => enqueue(id, { altKey: true });
                li.querySelector('[data-q=all]').onclick = () => enqueue(id, { shiftKey: true });
                list.appendChild(li);
                const input = Object.assign(document.createElement('input'), { type: 'hidden', name: `placements[${id}]`, value: n });
                form.appendChild(input);
                const el = node(id);
                const badge = document.createElementNS('http://www.w3.org/2000/svg', 'text');
                badge.setAttribute('class', 'badge');
                badge.setAttribute('x', +el.dataset.x + 34);
                badge.setAttribute('y', +el.dataset.y - 24);
                badge.textContent = `+${n}`;
                map.appendChild(badge);
            });
            document.getElementById('reserve-left').textContent = reserve - queued();
            document.getElementById('queue-confirm').disabled = queued() === 0;
        };
        const enqueue = (id, e) => {
            if (owners[id] !== me) return;
            if (e.altKey) { if (queue[id] && --queue[id] === 0) delete queue[id]; }
            else {
                const add = e.shiftKey ? reserve - queued() : Math.min(1, reserve - queued());
                if (add > 0) queue[id] = (queue[id] || 0) + add;
            }
            renderQueue();
        };
        document.getElementById('queue-reset')?.addEventListener('click', () => { Object.keys(queue).forEach(k => delete queue[k]); renderQueue(); });

        // ---- Attack odds: exact probability that a blitz takes the target.
        const ROLL = { // [attacker dice][defender dice] => list of [attLoss, defLoss, p]
            '3,2': [[0, 2, 2890 / 7776], [1, 1, 2611 / 7776], [2, 0, 2275 / 7776]],
            '3,1': [[0, 1, 855 / 1296], [1, 0, 441 / 1296]],
            '2,2': [[0, 2, 295 / 1296], [1, 1, 420 / 1296], [2, 0, 581 / 1296]],
            '2,1': [[0, 1, 125 / 216], [1, 0, 91 / 216]],
            '1,2': [[0, 1, 55 / 216], [1, 0, 161 / 216]],
            '1,1': [[0, 1, 15 / 36], [1, 0, 21 / 36]],
        };
        const memo = new Map();
        const win = (a, d) => { // a = attacking armies (excl. the one left behind)
            if (d <= 0) return 1;
            if (a <= 0) return 0;
            const key = a * 1000 + d;
            if (memo.has(key)) return memo.get(key);
            const p = ROLL[`${Math.min(3, a)},${Math.min(2, d)}`].reduce((s, [la, ld, q]) => s + q * win(a - la, d - ld), 0);
            memo.set(key, p);
            return p;
        };
        const showOdds = () => {
            const el = document.getElementById('odds');
            if (!el || phase !== 'attack') return;
            const from = fromSelect?.value, to = toSelect?.value;
            if (!from || !to) { el.textContent = ''; return; }
            const a = armies[from] - 1, d = armies[to];
            if (d == null) { el.textContent = 'Army count hidden by fog.'; return; }
            const capital = (window.board.capitals || []).includes(to);
            el.innerHTML = a > 200 ? '' : `${a} vs ${d} — blitz wins ${capital ? 'under' : ''} <b>${Math.round(win(a, d) * 100)}%</b>${capital ? ' (less: fortified capital)' : ''}`;
        };

        // ---- Quick amount buttons for occupy/fortify.
        document.querySelectorAll('.quick [data-set]').forEach(btn => btn.addEventListener('click', () => {
            const input = btn.closest('form').querySelector('input[name="count"]');
            const min = +input.min || 1, max = +input.max || min;
            input.value = { min, max, half: Math.max(min, Math.ceil(max / 2)) }[btn.dataset.set];
        }));
        const syncFortifyMax = () => {
            const input = document.getElementById('fortify-count');
            if (input && fromSelect?.value) { input.max = armies[fromSelect.value] - 1; input.value = input.max; }
        };

        document.querySelectorAll('.node').forEach(n => {
            const choose = (e) => {
                if (phase === 'reinforce' && document.getElementById('queue-list')) { enqueue(n.dataset.id, e); return; }
                const id = n.dataset.id;
                // A legal target wins; otherwise an own territory becomes the new source.
                if (!(fromSelect && fromSelect.value !== id && setTo(id))) setFrom(id);
                showOdds();
                syncFortifyMax();
            };
            n.addEventListener('click', choose);
            n.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); choose(e); } });
        });
        fromSelect?.addEventListener('change', () => { setFrom(fromSelect.value); showOdds(); syncFortifyMax(); });
        toSelect?.addEventListener('change', () => { mark('sel-to', toSelect.value); showOdds(); });
        if (fromSelect && toSelect) {
            [...fromSelect.options].forEach(o => { o.hidden = o.disabled = targetsFor(o.value).length === 0; });
            fromSelect.value = [...fromSelect.options].find(o => !o.disabled)?.value ?? '';
        }
        if (fromSelect?.value) setFrom(fromSelect.value);
        else if (toSelect) setSubmit(false);
        // Restore the previous selection so repeated attacks are one click.
        if (selection?.from && fromSelect && [...fromSelect.options].some(o => o.value === selection.from && !o.disabled)) {
            setFrom(selection.from);
            if (selection.to) setTo(selection.to);
        }
        showOdds();
        syncFortifyMax();
    })();

    // Turn timer: count down; when it runs out, offer to let the AI move.
    document.querySelectorAll('[data-deadline]').forEach(el => {
        const deadline = +el.dataset.deadline * 1000;
        const tick = () => {
            const left = Math.max(0, Math.round((deadline - Date.now()) / 1000));
            const h = Math.floor(left / 3600), m = Math.floor(left % 3600 / 60), s = left % 60;
            el.textContent = left ? `· ${h ? h + 'h ' : ''}${m}:${String(s).padStart(2, '0')} left` : '· time is up';
            if (!left) document.getElementById('skip-form')?.removeAttribute('hidden');
        };
        tick();
        setInterval(tick, 1000);
    });

    // ---- Mobile: the floating action panel can be tucked away (remembered per game).
    document.querySelectorAll('.collapse-toggle').forEach(btn => {
        const panel = btn.closest('.turn-panel'), key = 'collapsed:{{ $game->id }}';
        const set = c => { panel.classList.toggle('collapsed', c); btn.textContent = c ? 'show' : 'hide'; btn.setAttribute('aria-expanded', String(!c)); };
        set(sessionStorage.getItem(key) === '1');
        btn.addEventListener('click', () => { const c = !panel.classList.contains('collapsed'); sessionStorage.setItem(key, c ? '1' : '0'); set(c); });
    });

    // ---- Sound (opt-in, remembered): synthesised, no audio files.
    const sound = (() => {
        const btn = document.getElementById('sound-toggle');
        let on = localStorage.getItem('sound') === '1', ctx = null;
        const render = () => { if (btn) { btn.textContent = on ? '🔊 Sound on' : '🔇 Sound off'; btn.setAttribute('aria-pressed', String(on)); } };
        const audio = () => (ctx ??= new (window.AudioContext || window.webkitAudioContext)());
        const tone = (freq, at, len, type = 'sine', gain = .08) => {
            const a = audio(), o = a.createOscillator(), g = a.createGain(), t = a.currentTime + at;
            o.type = type; o.frequency.value = freq;
            g.gain.setValueAtTime(gain, t); g.gain.exponentialRampToValueAtTime(.0001, t + len);
            o.connect(g).connect(a.destination); o.start(t); o.stop(t + len);
        };
        btn?.addEventListener('click', () => { on = !on; localStorage.setItem('sound', on ? '1' : '0'); render(); if (on) tone(660, 0, .12); });
        render();
        return {
            dice: () => on && [0, .06, .13, .21, .3].forEach((t, i) => tone(180 + i * 37, t, .05, 'square', .05)),
            turn: () => on && [523, 659, 784].forEach((f, i) => tone(f, i * .12, .25)),
        };
    })();

    // ---- Roll the dice in, once per new battle (not on plain reloads).
    document.querySelectorAll('.battle-panel').forEach(p => {
        const key = 'roll:{{ $game->id }}';
        if (sessionStorage.getItem(key) !== p.dataset.roll) { p.classList.add('rolling'); try { sound.dice(); } catch (e) {} }
        sessionStorage.setItem(key, p.dataset.roll);
    });

    document.getElementById('show-goals')?.addEventListener('change', e => document.getElementById('map').classList.toggle('goals-off', !e.target.checked));

    // ---- Keyboard shortcuts: keys map to buttons marked data-key.
    document.addEventListener('keydown', e => {
        if (e.ctrlKey || e.metaKey || e.altKey || e.target.closest('input, select, textarea')) return;
        if (e.key === 'Escape') {
            document.querySelectorAll('.node.sel-from, .node.sel-to, .node.target').forEach(n => n.classList.remove('sel-from', 'sel-to', 'target'));
            document.getElementById('map')?.classList.remove('picking');
            return;
        }
        const btn = document.querySelector(`[data-key="${e.key.toLowerCase()}"]`);
        if (!btn || btn.disabled || btn.offsetParent === null) return;
        if (e.key === 'Enter' && e.target.closest('.node, button, a')) return;
        e.preventDefault();
        btn.click();
    });

    // ---- No double submits; keep the scroll position across the reload.
    const scrollKey = 'scroll:{{ $game->id }}';
    document.querySelectorAll('form:not(#chat-form)').forEach(f => f.addEventListener('submit', e => {
        if (e.defaultPrevented) return;
        if (f.dataset.busy) { e.preventDefault(); return; }
        f.dataset.busy = 1;
        sessionStorage.setItem(scrollKey, scrollY);
        setTimeout(() => f.querySelectorAll('button').forEach(b => b.classList.add('busy')));
    }));
    const savedScroll = sessionStorage.getItem(scrollKey);
    if (savedScroll !== null) { scrollTo(0, +savedScroll); sessionStorage.removeItem(scrollKey); }

    // ---- Multiplayer: make "your turn" hard to miss.
    @if ($multi && $myTurn && $state['winner'] === null)
    document.title = '▶ Your turn · ' + document.title;
    if (sessionStorage.getItem('turn-chime:{{ $game->id }}') !== '{{ $state['round'] }}') {
        sessionStorage.setItem('turn-chime:{{ $game->id }}', '{{ $state['round'] }}');
        try { sound.turn(); } catch (e) {}
    }
    if (document.hidden && 'Notification' in window && Notification.permission === 'granted') {
        new Notification(@json(config('app.name')), { body: 'It is your turn in campaign #{{ $game->id }}.' });
    }
    @endif
    document.querySelectorAll('.js-notify').forEach(b => {
        if (!('Notification' in window) || Notification.permission !== 'default') return;
        b.hidden = false;
        b.onclick = () => Notification.requestPermission().then(() => { b.hidden = true; });
    });

    // ---- Table talk: its own light polling, so typing is never interrupted by a reload.
    @if ($multi)
    (() => {
        const log = document.getElementById('chat-log'), form = document.getElementById('chat-form');
        if (!log) return;
        const colors = @json(array_map(fn ($i) => App\Game\Pieces::color($i), array_keys($state['players'])));
        const url = @json(route('chat.index', $game)), token = @json(csrf_token());
        let last = 0;
        const add = m => {
            if (m.id <= last) return;
            last = m.id;
            log.querySelector('.chat-empty')?.remove();
            const li = document.createElement('li'), who = document.createElement('b'), when = document.createElement('time');
            who.textContent = m.name + ':';
            who.style.color = colors[m.seat] || '#f1d991';
            when.textContent = m.at;
            li.append(who, document.createTextNode(m.body), when);
            log.appendChild(li);
            log.scrollTop = log.scrollHeight;
        };
        const poll = async () => {
            if (document.hidden) return;
            try {
                const res = await fetch(`${url}?after=${last}`, { headers: { Accept: 'application/json' } });
                if (res.ok) (await res.json()).messages.forEach(add);
            } catch (e) {}
        };
        form.addEventListener('submit', async e => {
            e.preventDefault();
            e.stopImmediatePropagation();
            const input = form.elements.body, body = input.value.trim();
            if (!body) return;
            input.value = '';
            try {
                const res = await fetch(url, { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify({ body }) });
                if (res.ok) add((await res.json()).message); else input.value = body;
            } catch (err) { input.value = body; }
        });
        poll();
        setInterval(poll, 4000);
    })();
    @endif

    // Refresh when another player (or the AI after them) changes the game.
    @if ($multi && $state['winner'] === null)
    (() => {
        let version = {{ $game->version }};
        const myTurn = {{ $myTurn ? 'true' : 'false' }};
        setInterval(async () => {
            if (document.hidden) return;
            try {
                const res = await fetch(@json(route('games.version', $game)), { headers: { Accept: 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                const typing = document.querySelector('#chat-form input')?.value.trim();
                if (data.version !== version && !myTurn && !typing) location.reload();
                if (typing) return; // reload once the message is sent
                version = data.version;
            } catch (e) {}
        }, myTurn ? 10000 : 3000);
    })();
    @endif
</script>
@endsection
