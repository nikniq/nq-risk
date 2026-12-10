@extends('layouts.app')

@section('title', 'Campaigns · Admin · '.config('app.name'))

@section('content')
@include('admin._nav')

<form method="GET" style="display:flex;gap:10px;margin-bottom:16px;max-width:620px">
    <select name="status" class="select" aria-label="Status">
        <option value="">Any status</option>
        @foreach (['waiting', 'active', 'won', 'lost', 'finished'] as $s)<option value="{{ $s }}" @selected($status === $s)>{{ ucfirst($s) }}</option>@endforeach
    </select>
    <select name="mode" class="select" aria-label="Mode">
        <option value="">Solo &amp; multiplayer</option>
        <option value="solo" @selected($mode === 'solo')>Solo</option>
        <option value="multi" @selected($mode === 'multi')>Multiplayer</option>
    </select>
    <button class="button" type="submit">Filter</button>
</form>

<section class="sheet">
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Campaign</th><th>Host</th><th>Status</th><th>Map · round</th><th>Updated</th><th></th></tr></thead>
        <tbody>
        @forelse ($games as $g)
            <tr>
                <td>#{{ $g->id }} · {{ $g->mode === 'multi' ? 'Multiplayer ('.$g->players_count.')' : 'Solo' }}</td>
                <td>@if ($g->user)<a href="{{ route('admin.users.show', $g->user) }}">{{ $g->user->name }}</a>@else<span class="small">Guest</span>@endif</td>
                <td>@include('admin._game_status')</td>
                <td class="small">{{ $g->state ? ucfirst($g->state['map'] ?? 'realms').' · '.$g->state['round'] : '—' }}</td>
                <td class="small">{{ $g->updated_at->diffForHumans() }}</td>
                <td>
                    <form method="POST" action="{{ route('admin.games.destroy', $g) }}" class="inline" onsubmit="return confirm('Delete campaign #{{ $g->id }}?')">
                        @csrf @method('DELETE') <button class="button btn-sm danger" type="submit">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="small">No campaigns match.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="pager">
        @if ($games->previousPageUrl())<a href="{{ $games->previousPageUrl() }}">← Newer</a>@endif
        <span class="small">Page {{ $games->currentPage() }} of {{ $games->lastPage() }} · {{ $games->total() }} campaigns</span>
        @if ($games->nextPageUrl())<a href="{{ $games->nextPageUrl() }}">Older →</a>@endif
    </div>
</section>
@endsection
