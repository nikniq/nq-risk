@extends('layouts.app')

@section('title', 'Users · Admin · '.config('app.name'))

@section('content')
@include('admin._nav')

<form method="GET" class="row" style="display:flex;gap:10px;margin-bottom:16px;max-width:520px">
    <input name="q" value="{{ $q }}" placeholder="Search name or email" aria-label="Search users">
    <button class="button" type="submit">Search</button>
</form>

<section class="sheet">
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Commander</th><th>Status</th><th>Sign-in</th><th>Campaigns</th><th>Joined</th></tr></thead>
        <tbody>
        @forelse ($users as $u)
            <tr>
                <td><a href="{{ route('admin.users.show', $u) }}">{{ $u->name }}</a><div class="small">{{ $u->email }}</div></td>
                <td>
                    @if ($u->is_admin)<span class="tag gold">admin</span>@endif
                    @if ($u->isSuspended())<span class="tag bad">suspended</span>
                    @elseif ($u->email_verified_at)<span class="tag good">verified</span>
                    @else<span class="tag">unverified</span>@endif
                </td>
                <td class="small">{{ $u->hasPassword() ? 'password' : '' }}{{ $u->hasPassword() && $u->social_accounts_count ? ' + ' : '' }}{{ $u->social_accounts_count ? $u->social_accounts_count.' provider'.($u->social_accounts_count > 1 ? 's' : '') : '' }}</td>
                <td>{{ $u->games_count }}</td>
                <td class="small">{{ $u->created_at->format('j M Y') }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="small">No matching accounts.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="pager">
        @if ($users->previousPageUrl())<a href="{{ $users->previousPageUrl() }}">← Newer</a>@endif
        <span class="small">Page {{ $users->currentPage() }} of {{ $users->lastPage() }} · {{ $users->total() }} accounts</span>
        @if ($users->nextPageUrl())<a href="{{ $users->nextPageUrl() }}">Older →</a>@endif
    </div>
</section>
@endsection
