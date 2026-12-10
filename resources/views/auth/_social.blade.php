@php $providers = App\Support\OAuthProviders::configured(); @endphp
@if ($providers !== [])
    <div class="separator">{{ $lead ?? 'or continue with' }}</div>
    <div class="social">
        @foreach ($providers as $key => $label)
            <a class="button" href="{{ route('oauth.redirect', $key) }}">Continue with {{ $label }}</a>
        @endforeach
    </div>
@endif
