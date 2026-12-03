<?php

namespace App\Http\Controllers;

use App\Models\SocialAccount;
use App\Models\User;
use App\Socialite\NikniqProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;

class OAuthController extends Controller
{
    public function redirect(string $provider): SymfonyRedirectResponse
    {
        if (! $this->isConfigured($provider)) {
            return redirect()->route('login')->withErrors([
                'oauth' => ucfirst($provider).' sign-in is not configured yet.',
            ]);
        }

        return $this->driver($provider)->redirect();
    }

    public function callback(string $provider): RedirectResponse
    {
        if (! $this->isConfigured($provider)) {
            return redirect()->route('login')->withErrors([
                'oauth' => ucfirst($provider).' sign-in is not configured yet.',
            ]);
        }

        if (request()->filled('error')) {
            return redirect()->route('login')->withErrors([
                'oauth' => 'The identity provider did not complete sign-in.',
            ]);
        }

        $identity = $this->driver($provider)->user();
        $raw = $identity->getRaw();
        $email = $identity->getEmail();
        $emailVerified = $provider === 'google'
            ? filter_var($raw['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)
            : filter_var(data_get($raw, config('services.nikniq.email_verified_path')), FILTER_VALIDATE_BOOLEAN);

        if (! $identity->getId() || ! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL) || ! $emailVerified) {
            return redirect()->route('login')->withErrors([
                'oauth' => 'The identity provider did not return a verified email address.',
            ]);
        }

        $email = Str::lower($email);
        $socialAccount = SocialAccount::query()
            ->where('provider', $provider)
            ->where('provider_user_id', $identity->getId())
            ->first();

        if ($socialAccount) {
            Auth::login($socialAccount->user);
            request()->session()->regenerate();

            return redirect()->intended(route('game'));
        }

        if (User::query()->where('email', $email)->exists()) {
            return redirect()->route('login')->withErrors([
                'oauth' => 'An account already uses this email. Sign in with that account before linking a provider.',
            ]);
        }

        DB::transaction(function () use ($identity, $provider, $email): void {
            $user = User::create([
                'name' => Str::limit($identity->getName() ?: Str::before($email, '@'), 255, ''),
                'email' => $email,
                'password' => Str::random(64),
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();

            SocialAccount::create([
                'user_id' => $user->id,
                'provider' => $provider,
                'provider_user_id' => $identity->getId(),
            ]);

            Auth::login($user);
            request()->session()->regenerate();
        });

        return redirect()->intended(route('game'));
    }

    private function driver(string $provider): AbstractProvider
    {
        if ($provider === 'google') {
            return Socialite::driver('google')->scopes(['openid', 'email', 'profile']);
        }

        return Socialite::buildProvider(
            NikniqProvider::class,
            config('services.nikniq')
        )->scopes(config('services.nikniq.scopes'))->enablePKCE();
    }

    private function isConfigured(string $provider): bool
    {
        if ($provider === 'google') {
            return filled(config('services.google.client_id'))
                && filled(config('services.google.client_secret'));
        }

        $config = config('services.nikniq');

        return filled($config['client_id'] ?? null)
            && filled($config['client_secret'] ?? null)
            && filled($config['authorization_url'] ?? null)
            && filled($config['token_url'] ?? null)
            && filled($config['user_url'] ?? null);
    }
}
