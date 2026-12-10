<?php

namespace App\Support;

use App\Socialite\NikniqProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Throwable;

/** The sign-in providers this app supports, and whether each is set up. */
final class OAuthProviders
{
    public const LABELS = ['google' => 'Google', 'nikniq' => 'Nikniq'];

    public static function label(string $provider): string
    {
        return self::LABELS[$provider] ?? ucfirst($provider);
    }

    /** @return array<string, string> provider => label, only those ready to use */
    public static function configured(): array
    {
        return array_filter(self::LABELS, fn ($label, $provider) => self::isConfigured($provider), ARRAY_FILTER_USE_BOTH);
    }

    public static function isConfigured(string $provider): bool
    {
        if ($provider === 'google') {
            return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
        }
        if ($provider !== 'nikniq') {
            return false;
        }

        self::discoverNikniq();
        $config = config('services.nikniq');

        return filled($config['client_id'] ?? null)
            && filled($config['client_secret'] ?? null)
            && filled($config['authorization_url'] ?? null)
            && filled($config['token_url'] ?? null)
            && filled($config['user_url'] ?? null);
    }

    public static function driver(string $provider): AbstractProvider
    {
        if ($provider === 'google') {
            return Socialite::driver('google')->scopes(['openid', 'email', 'profile']);
        }

        self::discoverNikniq();

        return Socialite::buildProvider(NikniqProvider::class, config('services.nikniq'))
            ->scopes(config('services.nikniq.scopes'))
            ->enablePKCE();
    }

    /**
     * With NIKNIQ_ISSUER set, fill any endpoint left blank from the issuer's
     * OpenID discovery document (cached for a day; explicit URLs win).
     */
    private static function discoverNikniq(): void
    {
        $issuer = rtrim((string) config('services.nikniq.issuer'), '/');
        $missing = array_filter(['authorization_url', 'token_url', 'user_url'], fn ($k) => blank(config("services.nikniq.$k")));
        if ($issuer === '' || $missing === []) {
            return;
        }

        $document = Cache::remember('oauth:nikniq:discovery:'.md5($issuer), now()->addDay(), function () use ($issuer) {
            try {
                return Http::timeout(5)->acceptJson()->get($issuer.'/.well-known/openid-configuration')->throw()->json() ?: [];
            } catch (Throwable $e) {
                Log::warning('Nikniq OpenID discovery failed', ['issuer' => $issuer, 'error' => $e->getMessage()]);

                return [];
            }
        });

        $fields = ['authorization_url' => 'authorization_endpoint', 'token_url' => 'token_endpoint', 'user_url' => 'userinfo_endpoint'];
        foreach ($missing as $key) {
            if (is_string($document[$fields[$key]] ?? null)) {
                config(["services.nikniq.$key" => $document[$fields[$key]]]);
            }
        }
    }
}
