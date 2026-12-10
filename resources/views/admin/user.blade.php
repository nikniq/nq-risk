@extends('layouts.app')

@section('title', $subject->name.' · Admin · '.config('app.name'))

@section('content')
@include('admin._nav')
@php $self = $subject->is(auth()->user()); @endphp

<h2 style="font-size:28px">{{ $subject->name }} @if ($subject->is_admin)<span class="tag gold">admin</span>@endif @if ($subject->isSuspended())<span class="tag bad">suspended</span>@endif</h2>
<p class="small">{{ $subject->email }} · {{ $subject->email_verified_at ? 'verified' : 'unverified' }} · joined {{ $subject->created_at->format('j M Y') }}
    · signs in with {{ collect([$subject->hasPassword() ? 'password' : null, ...array_map('ucfirst', $providers)])->filter()->join(', ') ?: 'nothing' }}</p>

<section class="statgrid">
    <div class="stat"><b>{{ $record['played'] }}</b><span>campaigns</span></div>
    <div class="stat"><b>{{ $record['won'] }}</b><span>victories</span></div>
    <div class="stat"><b>{{ $record['lost'] }}</b><span>defeats</span></div>
    <div class="stat"><b>{{ $record['active'] }}</b><span>in progress</span></div>
</section>

<section class="sheet">
    <h2>Actions</h2>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
        @foreach (array_filter([
            ! $subject->email_verified_at ? ['verify', 'Mark email verified', ''] : null,
            ! $subject->is_admin ? ['make_admin', 'Make admin', ''] : (! $self ? ['revoke_admin', 'Remove admin', ''] : null),
            $self ? null : ($subject->isSuspended() ? ['unsuspend', 'Lift suspension', ''] : ['suspend', 'Suspend', 'danger']),
        ]) as [$action, $label, $class])
            <form method="POST" action="{{ route('admin.users.update', $subject) }}" class="inline" @if ($action === 'suspend') onsubmit="return confirm('Suspend {{ e($subject->name) }}? They will be signed out.')" @endif>
                @csrf @method('PATCH') <input type="hidden" name="action" value="{{ $action }}">
                <button class="button btn-sm {{ $class }}" type="submit">{{ $label }}</button>
            </form>
        @endforeach
        @unless ($self)
            <form method="POST" action="{{ route('admin.users.destroy', $subject) }}" class="inline" onsubmit="return confirm('Delete {{ e($subject->email) }} and their campaigns? This cannot be undone.')">
                @csrf @method('DELETE') <button class="button btn-sm danger" type="submit">Delete account</button>
            </form>
        @endunless
    </div>
</section>

<section class="sheet">
    <h2>Hosted campaigns</h2>
    <div class="table-wrap"><table class="table">
        @forelse ($games as $g)
            <tr><td><a href="{{ route('games.show', $g) }}">#{{ $g->id }}</a> · {{ $g->mode === 'multi' ? 'Multiplayer' : 'Solo' }}</td><td>@include('admin._game_status')</td><td class="small">{{ $g->updated_at->diffForHumans() }}</td></tr>
        @empty <tr><td class="small">None.</td></tr> @endforelse
    </table></div>
</section>
@endsection
