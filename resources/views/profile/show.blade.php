@extends('layouts.app')

@section('title', 'Your profile · '.config('app.name'))

@push('head')
<style>
    .medals { display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 10px; }
    .medal { display: grid; grid-template-columns: 40px 1fr; grid-template-rows: auto auto; column-gap: 10px; align-items: center; padding: 10px; border: 1px solid #ffffff14; border-radius: 10px; opacity: .45; filter: grayscale(1); }
    .medal.earned { opacity: 1; filter: none; border-color: #d3b86e66; background: #d3b86e10; }
    .medal-icon { grid-row: span 2; font-size: 26px; text-align: center; }
    .medal b { font-size: 14px; color: #e8dfbf; }
    .medal .small { font-size: 12px; }
</style>
@endpush

@section('content')
@php $mapNames = collect(App\Game\Map::all())->map->name; @endphp
<div class="eyebrow">Commander profile</div>
<h1 style="font-size:clamp(30px,5vw,48px)">{{ $user->name }}</h1>
<p class="small">Serving since {{ $user->created_at->format('j F Y') }}@if ($user->is_admin) · <span class="tag gold">Admin</span>@endif</p>

@if (session('status'))<div class="status" style="margin-bottom:14px">{{ session('status') }}</div>@endif
@if ($errors->any())<div class="errors" style="margin-bottom:14px"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<section class="statgrid" aria-label="Service record">
    <div class="stat"><b>{{ $record['played'] }}</b><span>campaigns</span></div>
    <div class="stat"><b>{{ $record['won'] }}</b><span>victories</span></div>
    <div class="stat"><b>{{ $record['lost'] }}</b><span>defeats</span></div>
    <div class="stat"><b>{{ $record['won'] + $record['lost'] ? round($record['won'] / ($record['won'] + $record['lost']) * 100) . '%' : '—' }}</b><span>win rate</span></div>
    <div class="stat"><b>{{ $record['active'] }}</b><span>in progress</span></div>
    <div class="stat"><b style="font-size:20px;padding:6px 0">{{ $record['maps'] ? ($mapNames[array_key_first($record['maps'])] ?? ucfirst(array_key_first($record['maps']))) : '—' }}</b><span>favourite map</span></div>
</section>

<section class="sheet">
    <h2>Medals <span class="small">{{ count($record['medals']) }} / {{ count(App\Http\Controllers\ProfileController::MEDALS) }}</span></h2>
    <div class="medals">
        @foreach (App\Http\Controllers\ProfileController::MEDALS as $key => [$icon, $title, $how])
            <div @class(['medal', 'earned' => isset($record['medals'][$key])]) title="{{ $how }}">
                <span class="medal-icon" aria-hidden="true">{{ $icon }}</span>
                <b>{{ $title }}</b><span class="small">{{ isset($record['medals'][$key]) ? 'Earned' : $how }}</span>
            </div>
        @endforeach
    </div>
</section>

<div class="grid2">
    <section class="sheet">
        <h2>Details</h2>
        <form method="POST" action="{{ route('profile.update') }}">
            @csrf @method('PATCH')
            <div class="field"><label for="name">Commander name</label><input id="name" name="name" value="{{ old('name', $user->name) }}" maxlength="60" required></div>
            <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required>
                <span class="small">Changing it means verifying the new address.</span></div>
            <label class="small" style="display:flex;gap:8px;align-items:center;font-weight:500;margin-bottom:16px"><input type="checkbox" name="notify_turns" value="1" style="width:auto" @checked(old('notify_turns', $user->notify_turns))> Email me when it's my turn in a multiplayer campaign</label>
            <button class="button primary" type="submit">Save details</button>
        </form>
    </section>

    <section class="sheet">
        <h2>{{ $user->hasPassword() ? 'Change password' : 'Set a password' }}</h2>
        @unless ($user->hasPassword())<p class="small" style="margin-top:0">You sign in with {{ collect($linked)->map(fn ($p) => $providers[$p] ?? $p)->join(' or ') }}. Add a password to sign in with your email too.</p>@endunless
        <form method="POST" action="{{ route('profile.password') }}">
            @csrf @method('PUT')
            @if ($user->hasPassword())<div class="field"><label for="current_password">Current password</label><input id="current_password" name="current_password" type="password" autocomplete="current-password" required></div>@endif
            <div class="field"><label for="password">New password</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required></div>
            <div class="field"><label for="password_confirmation">Confirm new password</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required></div>
            <button class="button" type="submit">Save password</button>
        </form>
    </section>

    <section class="sheet">
        <h2>Connected sign-ins</h2>
        @foreach ($providers as $key => $label)
            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 0;border-bottom:1px solid #ffffff10">
                <span><b>{{ $label }}</b> @if (in_array($key, $linked))<span class="tag good">connected</span>@endif</span>
                @if (in_array($key, $linked))
                    <form method="POST" action="{{ route('profile.disconnect', $key) }}" class="inline" onsubmit="return confirm('Disconnect {{ $label }}?')">
                        @csrf @method('DELETE') <button class="button btn-sm" type="submit">Disconnect</button>
                    </form>
                @elseif (isset($configured[$key]))
                    <a class="button btn-sm" href="{{ route('oauth.redirect', $key) }}">Connect</a>
                @else
                    <span class="small">not available</span>
                @endif
            </div>
        @endforeach
    </section>

    <section class="sheet" style="border-color:#bd5b4955">
        <h2>Delete account</h2>
        <p class="small" style="margin-top:0">Removes your account and every campaign you host. This can't be undone.</p>
        <form method="POST" action="{{ route('profile.destroy') }}" onsubmit="return confirm('Delete your account for good?')">
            @csrf @method('DELETE')
            <div class="field">
                @if ($user->hasPassword())
                    <label for="confirm">Your password</label><input id="confirm" name="confirm" type="password" autocomplete="current-password" required>
                @else
                    <label for="confirm">Type DELETE to confirm</label><input id="confirm" name="confirm" pattern="DELETE" required>
                @endif
            </div>
            <button class="button danger" type="submit">Delete my account</button>
        </form>
    </section>
</div>
@endsection
