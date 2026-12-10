<?php

namespace App\Http\Controllers;

use App\Models\SocialAccount;
use App\Models\User;
use App\Support\OAuthProviders;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Two\InvalidStateException;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

/**
 * Sign in with Google or Nikniq. Signed out, it signs in (or creates an
 * account); signed in, it links the provider to the current account.
 */
class OAuthController extends Controller
{
    public function redirect(string $provider): SymfonyRedirectResponse
    {
        if (! OAuthProviders::isConfigured($provider)) {
            return $this->fail(OAuthProviders::label($provider).' sign-in is not configured yet.');
        }

        return OAuthProviders::driver($provider)->redirect();
    }

    public function callback(string $provider): RedirectResponse
    {
        $label = OAuthProviders::label($provider);
        if (! OAuthProviders::isConfigured($provider)) {
            return $this->fail("$label sign-in is not configured yet.");
        }
        if (request()->filled('error')) {
            return $this->fail("$label sign-in was cancelled or refused.");
        }

        try {
            $identity = OAuthProviders::driver($provider)->user();
        } catch (InvalidStateException) {
            return $this->fail("The $label sign-in session expired. Please try again.");
        } catch (Throwable $e) {
            Log::warning('OAuth callback failed', ['provider' => $provider, 'error' => $e->getMessage()]);

            return $this->fail("$label sign-in failed. Please try again.");
        }

        if (! $identity->getId()) {
            return $this->fail("$label did not identify your account.");
        }

        $existing = SocialAccount::query()
            ->where('provider', $provider)
            ->where('provider_user_id', (string) $identity->getId())
            ->first();

        if (Auth::check()) {
            return $this->link(Auth::user(), $provider, (string) $identity->getId(), $existing);
        }

        if ($existing) {
            if ($existing->user->isSuspended()) {
                return $this->fail('This account is suspended.');
            }
            Auth::login($existing->user, remember: true);
            request()->session()->regenerate();

            return redirect()->intended(route('game'));
        }

        $raw = $identity->getRaw();
        $email = $identity->getEmail();
        $verified = $provider === 'google'
            ? filter_var($raw['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)
            : filter_var(data_get($raw, config('services.nikniq.email_verified_path')), FILTER_VALIDATE_BOOLEAN);

        if (! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL) || ! $verified) {
            return $this->fail("$label did not return a verified email address.");
        }

        $email = Str::lower($email);
        if (User::query()->where('email', $email)->exists()) {
            return $this->fail("An account already uses this email. Sign in with it, then connect $label from your profile.");
        }

        DB::transaction(function () use ($identity, $provider, $email): void {
            $user = User::create([
                'name' => Str::limit($identity->getName() ?: Str::before($email, '@'), 255, ''),
                'email' => $email,
                'password' => null,
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->socialAccounts()->create(['provider' => $provider, 'provider_user_id' => (string) $identity->getId()]);

            Auth::login($user, remember: true);
            request()->session()->regenerate();
        });

        return redirect()->intended(route('game'));
    }

    private function link(User $user, string $provider, string $providerId, ?SocialAccount $existing): RedirectResponse
    {
        $label = OAuthProviders::label($provider);
        if ($existing && $existing->user_id !== $user->id) {
            return redirect()->route('profile')->withErrors(['oauth' => "That $label account is already connected to another commander."]);
        }
        if (! $existing) {
            $user->socialAccounts()->where('provider', $provider)->delete();
            $user->socialAccounts()->create(['provider' => $provider, 'provider_user_id' => $providerId]);
        }

        return redirect()->route('profile')->with('status', "$label connected.");
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route(Auth::check() ? 'profile' : 'login')->withErrors(['oauth' => $message]);
    }
}
