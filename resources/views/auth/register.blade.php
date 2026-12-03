@extends('layouts.app')

@section('title', 'Create account · '.config('app.name'))

@section('content')
<section class="card">
    <div class="eyebrow">Claim your command</div>
    <h2>Create account</h2>
    <p class="small">Sign up to prepare for your first campaign.</p>

    @if ($errors->any())
        <div class="errors"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('register.store') }}">
        @csrf
        <div class="field">
            <label for="name">Name</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required autofocus>
        </div>
        <div class="field">
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="new-password" required>
        </div>
        <div class="field">
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
        </div>
        <button class="button primary" type="submit">Create account</button>
    </form>

    <div class="separator">or sign up with</div>
    <div class="social">
        <a class="button" href="{{ route('oauth.redirect', 'google') }}">Continue with Google</a>
        <a class="button" href="{{ route('oauth.redirect', 'nikniq') }}">Continue with Nikniq</a>
    </div>
    <p class="small" style="margin-top:22px">Already registered? <a href="{{ route('login') }}">Sign in</a></p>
</section>
@endsection
