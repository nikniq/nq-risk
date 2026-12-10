@extends('layouts.app')

@section('title', 'Campaign lobby · '.config('app.name'))

@push('head')
<style>
    .daily { display: grid; grid-template-columns: 1fr 260px; gap: 20px; padding: 22px; margin: 22px 0 8px; border: 1px solid #d3b86e55; border-radius: 14px; background: linear-gradient(120deg, #2b2a1a, #171d19 60%); }
    .daily-leaders { padding-left: 20px; border-left: 1px solid #ffffff18; }
    .daily-leaders .region-row { display: flex; justify-content: space-between; font-size: 14px; padding: 3px 0; }
    @media (max-width: 760px) { .daily { grid-template-columns: 1fr; } .daily-leaders { padding: 14px 0 0; border-left: 0; border-top: 1px solid #ffffff18; } }
</style>
@endpush

@section('content')
<div class="eyebrow">Command center</div>
<h1>Welcome, {{ auth()->user()?->name ?? 'Commander' }}.</h1>
<p>Pick a map and conquer every territory. Hold a whole region at the start of your turn for bonus armies. New here? <a href="{{ route('how-to-play') }}">Read how to play</a>.</p>

@guest
    <div class="status" style="margin-bottom: 14px">You're playing as a guest. Your campaigns live in this browser session — <a href="{{ route('register') }}">create an account</a> or <a href="{{ route('login') }}">sign in</a> to keep them.</div>
@endguest
@if (session('status'))<div class="status">{{ session('status') }}</div>@endif
@if ($errors->any())<div class="errors"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

@php $d = $daily->setup(); $leaders = $daily->leaders(5); @endphp
<section class="daily" aria-label="Daily challenge">
    <div>
        <div class="eyebrow">Daily challenge · {{ \Illuminate\Support\Carbon::parse($daily->date)->format('l j F') }}</div>
        <h2 style="margin:8px 0 6px">{{ $maps[$d['map']]->name }} · {{ $d['opponents'] }} {{ ucfirst($d['difficulty']) }} opponents{{ $d['rules'] ? ' · '.collect($d['rules'])->map(fn ($r) => ['capitals' => '★ Capitals', 'missions' => '🗝 Missions', 'fog' => 'Fog of war'][$r] ?? $r)->join(' + ') : '' }}</h2>
        <p class="small" style="margin:0">Everyone gets the same starting position today. Win in as few rounds as you can.@guest <a href="{{ route('register') }}">Sign up</a> to post your time.@endguest</p>
        <form method="POST" action="{{ route('daily.store') }}" style="margin-top:12px">@csrf <button class="button primary" type="submit">Take today's challenge</button></form>
    </div>
    <div class="daily-leaders">
        <strong>Fastest today</strong>
        @forelse ($leaders as $i => $l)
            <div class="region-row"><span>{{ ['🥇', '🥈', '🥉'][$i] ?? ($i + 1).'.' }} {{ $l['name'] }}</span><span class="small">{{ $l['rounds'] }} rounds</span></div>
        @empty
            <p class="small" style="margin:6px 0 0">No victories yet. Be the first.</p>
        @endforelse
    </div>
</section>

<section class="board" aria-label="Campaign overview">
    <article class="territory">
        <strong>New campaign</strong>
        <form method="POST" action="{{ route('games.store') }}">
            @csrf
            <div class="field">
                <label for="map">Map</label>
                <select id="map" name="map" class="select">
                    @foreach ($maps as $id => $m)
                        <option value="{{ $id }}" @selected($loop->first)>{{ $m->name }} — {{ count($m->territories) }} territories</option>
                    @endforeach
                </select>
                <span class="small" id="map-description">{{ reset($maps)->description }}</span>
            </div>
            <div class="field">
                <label for="opponents">AI opponents</label>
                <select id="opponents" name="opponents" class="select">
                    @foreach ([1, 2, 3, 4] as $n)
                        <option value="{{ $n }}" @selected($n === 2)>{{ $n }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="difficulty">Difficulty</label>
                <select id="difficulty" name="difficulty" class="select">
                    <option value="easy">Easy — cautious, rarely attacks you</option>
                    <option value="normal" selected>Normal — every commander for themselves</option>
                    <option value="hard">Hard — the AIs focus on you and break your bonuses</option>
                </select>
            </div>
            @include('game._rules')
            <button class="button primary" type="submit">Start campaign</button>
        </form>
    </article>
    <article class="territory">
        <strong>Play with friends</strong>
        <form method="POST" action="{{ route('multi.store') }}">
            @csrf
            @guest
                <div class="field"><label for="mp-name">Your name</label><input id="mp-name" name="name" maxlength="40" value="{{ old('name') }}" required></div>
            @endguest
            <div class="field">
                <label for="mp-map">Map</label>
                <select id="mp-map" name="map" class="select">
                    @foreach ($maps as $id => $m)<option value="{{ $id }}">{{ $m->name }}</option>@endforeach
                </select>
            </div>
            <div class="row" style="display:flex;gap:8px">
                <div class="field" style="flex:1"><label for="seats">Players</label>
                    <select id="seats" name="seats" class="select">@foreach ([2, 3, 4, 5] as $n)<option value="{{ $n }}">{{ $n }}</option>@endforeach</select>
                </div>
                <div class="field" style="flex:1"><label for="ai">+ AI</label>
                    <select id="ai" name="ai" class="select">@foreach ([0, 1, 2, 3] as $n)<option value="{{ $n }}">{{ $n }}</option>@endforeach</select>
                </div>
            </div>
            <div class="field"><label for="turn_minutes">Turn time limit</label>
                <select id="turn_minutes" name="turn_minutes" class="select">
                    <option value="0">None — host can hand absent players to the AI</option>
                    <option value="2">2 minutes</option>
                    <option value="5" selected>5 minutes</option>
                    <option value="10">10 minutes</option>
                    <option value="30">30 minutes</option>
                    <option value="1440">1 day (play by mail)</option>
                </select>
            </div>
            <div class="field"><label for="mp-difficulty">AI difficulty</label>
                <select id="mp-difficulty" name="difficulty" class="select">
                    <option value="easy">Easy</option>
                    <option value="normal" selected>Normal</option>
                    <option value="hard">Hard — AIs gang up on the humans</option>
                </select>
            </div>
            @include('game._rules')
            <button class="button primary" type="submit">Create &amp; invite</button>
        </form>
        <div class="field">
            <label for="code">Have an invite code?</label>
            <form onsubmit="event.preventDefault(); const c = this.code.value.trim(); if (c) location.assign(@json(url('/join')) + '/' + encodeURIComponent(c.toUpperCase()));" style="display:flex;gap:8px">
                <input id="code" name="code" placeholder="ABCD1234" maxlength="16">
                <button class="button" type="submit" style="flex:0 0 auto">Join</button>
            </form>
        </div>
    </article>
    <article class="territory" style="grid-column: span 3">
        <strong>Your campaigns</strong>
        @forelse ($games as $g)
            <div class="campaign-row">
                @if ($g->isLegacy())
                    <form method="POST" action="{{ route('games.destroy', $g) }}" style="display:flex;gap:10px;align-items:center">
                        @csrf @method('DELETE')
                        <span>Campaign #{{ $g->id }} <span class="small">· retired map</span></span>
                        <button class="button" type="submit" style="min-height:30px;padding:0 10px">Delete</button>
                    </form>
                    @continue
                @endif
                <a href="{{ route('games.show', $g) }}">Campaign #{{ $g->id }}{{ $g->isMultiplayer() ? ' · multiplayer' : '' }}</a>
                @if ($g->isWaiting())
                    <span class="small">Waiting for players · {{ $g->players->count() }}/{{ $g->settings['seats'] }} joined · {{ App\Game\Map::get($g->settings['map'])->name }}</span>
                @else
                    @php
                        $mySeat = $g->isMultiplayer() ? $g->players->first(fn ($p) => auth()->id() ? $p->user_id === auth()->id() : $p->guest_token === session(App\Support\GuestPlayer::SESSION_KEY))?->seat : 0;
                        $yourTurn = $g->status === 'active' && $mySeat !== null && $g->state['turn'] === $mySeat;
                    @endphp
                    <span class="small">{!! $yourTurn ? '<b style="color:#f1d991">Your turn</b>' : e(ucfirst($g->status)) !!} · {{ App\Game\Map::get($g->state['map'] ?? App\Game\Map::LEGACY)->name }} · {{ ucfirst($g->state['difficulty'] ?? 'normal') }}{{ in_array('capitals', $g->state['rules'] ?? []) ? ' · ★ Capitals' : '' }}{{ in_array('fog', $g->state['rules'] ?? []) ? ' · Fog' : '' }}{{ in_array('neutral', $g->state['rules'] ?? []) ? ' · Neutrals' : '' }}{{ in_array('missions', $g->state['rules'] ?? []) ? ' · Missions' : '' }}{{ isset($g->state['daily']) ? ' · 📅 Daily '.$g->state['daily'] : '' }} · round {{ $g->state['round'] }} · {{ count(array_filter($g->state['players'], fn ($pl) => empty($pl['neutral']))) }} players · {{ $g->updated_at->diffForHumans() }}</span>
                @endif
            </div>
        @empty
            <span class="small">No campaigns yet. Start one to deploy your armies.</span>
        @endforelse
    </article>
</section>

<section style="margin-top: 34px">
    <h2>Rules of engagement</h2>
    <p class="small">
        <b>Reinforce:</b> receive one army per three territories (minimum 3) plus region bonuses, and trade sets of three cards for escalating bonuses (4, 6, 8, 10, 12, 15, then +5).
        <b>Attack:</b> roll up to 3 dice against up to 2; highest dice are compared and defenders win ties.
        <b>Fortify:</b> make one move between connected territories to end your turn. Conquer at least one territory in a turn to earn a card.
    </p>
</section>
<script>
    (() => {
        const descriptions = @json(array_map(fn ($m) => $m->description, $maps));
        const select = document.getElementById('map');
        select?.addEventListener('change', () => { document.getElementById('map-description').textContent = descriptions[select.value]; });
    })();
</script>
@endsection
