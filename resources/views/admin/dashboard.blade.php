@extends('layouts.app')

@section('title', 'Admin · '.config('app.name'))

@section('content')
@include('admin._nav')

<h2>Commanders</h2>
<section class="statgrid">
    <div class="stat"><b>{{ $users['total'] }}</b><span>accounts</span></div>
    <div class="stat"><b>{{ $users['verified'] }}</b><span>verified</span></div>
    <div class="stat"><b>{{ $users['week'] }}</b><span>joined this week</span></div>
    <div class="stat"><b>{{ $users['admins'] }}</b><span>admins</span></div>
    <div class="stat"><b>{{ $users['suspended'] }}</b><span>suspended</span></div>
</section>

<h2>Campaigns</h2>
<section class="statgrid">
    <div class="stat"><b>{{ $games['total'] }}</b><span>all time</span></div>
    <div class="stat"><b>{{ $games['active'] }}</b><span>in progress</span></div>
    <div class="stat"><b>{{ $games['waiting'] }}</b><span>in lobbies</span></div>
    <div class="stat"><b>{{ $games['multiplayer'] }}</b><span>multiplayer</span></div>
    <div class="stat"><b>{{ $games['guest'] }}</b><span>guest</span></div>
    <div class="stat"><b>{{ $games['today'] }}</b><span>started today</span></div>
</section>

<div class="grid2">
    <section class="sheet">
        <h2>Newest commanders</h2>
        <div class="table-wrap"><table class="table">
            @forelse ($recentUsers as $u)
                <tr><td><a href="{{ route('admin.users.show', $u) }}">{{ $u->name }}</a><div class="small">{{ $u->email }}</div></td><td class="small">{{ $u->created_at->diffForHumans() }}</td></tr>
            @empty <tr><td class="small">No accounts yet.</td></tr> @endforelse
        </table></div>
    </section>
    <section class="sheet">
        <h2>Latest campaigns</h2>
        <div class="table-wrap"><table class="table">
            @forelse ($recentGames as $g)
                <tr><td>#{{ $g->id }} · {{ $g->mode === 'multi' ? 'Multiplayer' : 'Solo' }}<div class="small">{{ $g->user?->name ?? 'Guest' }}</div></td><td>@include('admin._game_status')</td><td class="small">{{ $g->created_at->diffForHumans() }}</td></tr>
            @empty <tr><td class="small">No campaigns yet.</td></tr> @endforelse
        </table></div>
    </section>
</div>
@endsection
