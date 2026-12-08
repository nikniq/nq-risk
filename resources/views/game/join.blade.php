@extends('layouts.app')

@section('title', 'Join campaign · '.config('app.name'))

@section('content')
<div class="card">
    <div class="eyebrow">Multiplayer invite</div>
    <h2>Join {{ $host?->name ?? 'a' }}'s campaign</h2>
    @php $s = $game->settings; @endphp
    <p class="small">{{ App\Game\Map::get($s['map'])->name }} · {{ $game->players->count() }}/{{ $s['seats'] }} players joined</p>

    @if ($errors->any())<div class="errors"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    @if (! $game->isWaiting())
        <div class="errors">This campaign has already started.</div>
    @elseif ($game->players->count() >= $s['seats'])
        <div class="errors">This campaign is full.</div>
    @else
        <form method="POST" action="{{ route('multi.join.store', $game->invite_code) }}">
            @csrf
            @guest
                <div class="field">
                    <label for="name">Your commander name</label>
                    <input id="name" name="name" value="{{ old('name') }}" maxlength="40" required autofocus>
                </div>
                <p class="small">Playing as a guest. <a href="{{ route('login') }}">Sign in</a> to keep this campaign on your account.</p>
            @else
                <p class="small">Joining as <b>{{ auth()->user()->name }}</b>.</p>
            @endguest
            <button class="button primary" type="submit">Join campaign</button>
        </form>
    @endif
</div>
@endsection
