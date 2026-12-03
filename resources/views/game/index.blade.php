@extends('layouts.app')

@section('title', 'Campaign lobby · '.config('app.name'))

@section('content')
<div class="eyebrow">Command center</div>
<h1>Welcome, {{ auth()->user()->name }}.</h1>
<p>Conquer all 24 territories of the Shattered Realms. Hold a whole region at the start of your turn for bonus armies.</p>

@if (session('status'))<div class="status">{{ session('status') }}</div>@endif
@if ($errors->any())<div class="errors"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<section class="board" aria-label="Campaign overview">
    <article class="territory">
        <strong>New campaign</strong>
        <form method="POST" action="{{ route('games.store') }}">
            @csrf
            <div class="field">
                <label for="opponents">AI opponents</label>
                <select id="opponents" name="opponents" class="select">
                    @foreach ([1, 2, 3, 4] as $n)
                        <option value="{{ $n }}" @selected($n === 2)>{{ $n }}</option>
                    @endforeach
                </select>
            </div>
            <button class="button primary" type="submit">Start campaign</button>
        </form>
    </article>
    <article class="territory" style="grid-column: span 2">
        <strong>Your campaigns</strong>
        @forelse ($games as $g)
            <div class="campaign-row">
                <a href="{{ route('games.show', $g) }}">Campaign #{{ $g->id }}</a>
                <span class="small">{{ ucfirst($g->status) }} · round {{ $g->state['round'] }} · {{ count($g->state['players']) }} players · {{ $g->updated_at->diffForHumans() }}</span>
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
@endsection
