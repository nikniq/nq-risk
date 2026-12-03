<?php

namespace App\Socialite;

use Illuminate\Support\Arr;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\User;

class NikniqProvider extends AbstractProvider
{
    protected function getAuthUrl($state)
    {
        return $this->buildAuthUrlFromBase(config('services.nikniq.authorization_url'), $state);
    }

    protected function getTokenUrl()
    {
        return config('services.nikniq.token_url');
    }

    protected function getUserByToken($token)
    {
        $response = $this->getHttpClient()->get(config('services.nikniq.user_url'), [
            'headers' => [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer '.$token,
            ],
        ]);

        return json_decode($response->getBody(), true, flags: JSON_THROW_ON_ERROR);
    }

    protected function mapUserToObject(array $user)
    {
        return (new User)->setRaw($user)->map([
            'id' => Arr::get($user, config('services.nikniq.user_id_path')),
            'nickname' => Arr::get($user, config('services.nikniq.name_path')),
            'name' => Arr::get($user, config('services.nikniq.name_path')),
            'email' => Arr::get($user, config('services.nikniq.email_path')),
            'avatar' => Arr::get($user, 'picture'),
        ]);
    }
}
