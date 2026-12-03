@extends('layouts.app')

@section('title', 'Verify your email · '.config('app.name'))

@section('content')
<section class="card">
    <div class="eyebrow">One last step</div>
    <h2>Verify your email</h2>
    <p>We sent a verification link to <strong>{{ auth()->user()->email }}</strong>. Confirm your address to enter the campaign lobby.</p>
    @if (session('status'))<div class="status">{{ session('status') }}</div>@endif
    @if ($errors->any())
        <div class="errors"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button class="button primary" type="submit">Resend verification email</button>
    </form>
</section>
@endsection
