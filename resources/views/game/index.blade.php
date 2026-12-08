@extends('layouts.app')

@section('title', 'Campaign lobby · '.config('app.name'))

@section('content')
<div class="eyebrow">Command center</div>
<h1>Welcome, {{ auth()->user()?->name ?? 'Commander' }}.</h1>
<p>Pick a map and conquer every territory. Hold a whole region at the start of your turn for bonus armies.</p>

@guest
    <div class="status" style="margin-bottom: 14px">You're playing as a guest. Your campaigns live in this browser session — <a href="{{ route('register') }}">create an account</a> or <a href="{{ route('login') }}">sign in</a> to keep them.</div>
@endguest
@if (session('status'))<div class="status">{{ session('status') }}</div>@endif
@if ($errors->any())<div class="errors"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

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
                    <option value="easy">Easy — cautious, never regroups</option>
                    <option value="normal" selected>Normal</option>
                    <option value="hard">Hard — relentless, breaks your region bonuses</option>
                </select>
            </div>
            <button class="button primary" type="submit">Start campaign</button>
        </form>
    </article>
    <article class="territory" style="grid-column: span 2">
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
                <a href="{{ route('games.show', $g) }}">Campaign #{{ $g->id }}</a>
                <span class="small">{{ ucfirst($g->status) }} · {{ App\Game\Map::get($g->state['map'] ?? App\Game\Map::LEGACY)->name }} · {{ ucfirst($g->state['difficulty'] ?? 'normal') }} · round {{ $g->state['round'] }} · {{ count($g->state['players']) }} players · {{ $g->updated_at->diffForHumans() }}</span>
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
