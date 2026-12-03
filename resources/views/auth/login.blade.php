@extends('layouts.app')

@section('title', 'Sign in · '.config('app.name'))

@section('content')
<section class="card">
    <div class="eyebrow">Return to the front</div>
    <h2>Sign in</h2>
    <p class="small">Pick up where your campaign left off.</p>

    @if ($errors->any())
        <div class="errors"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @if (session('status'))<div class="status">{{ session('status') }}</div>@endif

    <form method="POST" action="{{ route('login.store') }}">
        @csrf
        <div class="field">
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
        </div>
        <label class="small"><input type="checkbox" name="remember" value="1" style="width:auto"> Keep me signed in</label>
        <div style="margin-top:20px"><button class="button primary" type="submit">Sign in</button></div>
    </form>

    <div class="separator">or continue with</div>
    <div class="social">
        <a class="button" href="{{ route('oauth.redirect', 'google') }}">Continue with Google</a>
        <a class="button" href="{{ route('oauth.redirect', 'nikniq') }}">Continue with Nikniq</a>
    </div>
    <p class="small" style="margin-top:22px">New commander? <a href="{{ route('register') }}">Create an account</a></p>
</section>
@endsection
