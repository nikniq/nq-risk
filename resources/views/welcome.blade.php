@extends('layouts.app')

@section('title', config('app.name').' · Strategy begins here')

@section('content')
<section class="hero">
    <div class="eyebrow">A world in play</div>
    <h1>Every move<br>changes the map.</h1>
    <p>A turn-based strategy game inspired by classic territorial conquest. Build your command, make alliances, and choose where to advance.</p>
    <div class="actions">
        <a class="button primary" href="{{ route('game') }}">Play now — no account needed</a>
        <a class="button" href="{{ route('register') }}">Create your command</a>
        <a class="button" href="{{ route('login') }}">Sign in</a>
    </div>
</section>
<section class="board" aria-label="Game principles">
    <article class="territory"><strong>Claim territory</strong><span class="small">Expand across a changing world map.</span></article>
    <article class="territory"><strong>Manage your forces</strong><span class="small">Balance defense with the next strategic move.</span></article>
    <article class="territory"><strong>Outthink rivals</strong><span class="small">Choose your timing, alliances, and objectives.</span></article>
</section>
@endsection
