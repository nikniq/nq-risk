@extends('layouts.app')

@section('title', 'Waiting room · '.config('app.name'))

@section('content')
@php
    $s = $game->settings;
    $map = App\Game\Map::get($s['map']);
    $link = route('multi.join', $game->invite_code);
    $full = $game->players->count() >= $s['seats'];
@endphp
<div class="eyebrow">Multiplayer campaign #{{ $game->id }} · waiting for players</div>
<h1>Gather your allies.</h1>
<p>{{ $map->name }} · {{ $s['seats'] }} human seats{{ $s['ai'] ? ' + '.$s['ai'].' AI ('.$s['difficulty'].')' : '' }}{{ ($s['turn_minutes'] ?? 0) ? ' · '.(($s['turn_minutes'] >= 1440) ? '1 day' : $s['turn_minutes'].' min').' per turn' : '' }}{{ in_array('capitals', $s['rules'] ?? []) ? ' · ★ Capitals' : '' }}{{ in_array('fog', $s['rules'] ?? []) ? ' · Fog of war' : '' }}</p>

@if ($errors->any())<div class="errors"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<section class="board" aria-label="Waiting room">
    <article class="territory" style="grid-column: span 2">
        <strong>Invite link</strong>
        <div class="row" style="display:flex;gap:8px;margin-top:8px">
            <input id="invite" value="{{ $link }}" readonly onclick="this.select()">
            <button class="button" type="button" id="copy" style="flex:0 0 auto">Copy</button>
        </div>
        <p class="small">Or share the code <b style="letter-spacing:.15em">{{ $game->invite_code }}</b>. Friends can join as guests or with an account.</p>
    </article>
    <article class="territory">
        <strong>Players ({{ $game->players->count() }}/{{ $s['seats'] }})</strong>
        @foreach ($game->players as $p)
            <div class="campaign-row">{{ $p->name }}{{ $p->seat === 0 ? ' · host' : '' }}{{ $p->seat === $mySeat ? ' (you)' : '' }}</div>
        @endforeach
        @for ($i = $game->players->count(); $i < $s['seats']; $i++)
            <div class="campaign-row small">Open seat…</div>
        @endfor
    </article>
</section>

<div class="actions">
    @if ($isHost)
        <form method="POST" action="{{ route('multi.start', $game) }}">
            @csrf
            <button class="button primary" type="submit" @disabled($game->players->count() < 2)>
                {{ $full ? 'Start campaign' : 'Start now with '.$game->players->count().' players' }}
            </button>
        </form>
        <form method="POST" action="{{ route('games.destroy', $game) }}" onsubmit="return confirm('Cancel this campaign?')">
            @csrf @method('DELETE') <button class="button" type="submit">Cancel</button>
        </form>
    @else
        <span class="small">Waiting for the host to start…</span>
        <form method="POST" action="{{ route('multi.leave', $game) }}">@csrf <button class="button" type="submit">Leave</button></form>
    @endif
</div>

<script>
    document.getElementById('copy').addEventListener('click', async e => {
        await navigator.clipboard?.writeText(document.getElementById('invite').value);
        e.target.textContent = 'Copied';
    });
    (() => {
        let version = {{ $game->version }};
        setInterval(async () => {
            if (document.hidden) return;
            try {
                const res = await fetch(@json(route('games.version', $game)), { headers: { Accept: 'application/json' } });
                if (res.status === 404) return location.assign(@json(route('game')));
                const data = await res.json();
                if (data.version !== version) location.reload();
            } catch (e) {}
        }, 3000);
    })();
</script>
@endsection
