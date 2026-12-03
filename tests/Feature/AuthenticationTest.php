<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_sends_verification_email_and_blocks_unverified_access(): void
    {
        Notification::fake();

        $response = $this->post(route('register.store'), [
            'name' => 'Commander',
            'email' => 'commander@example.com',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
        ]);

        $user = User::where('email', 'commander@example.com')->firstOrFail();

        $response->assertRedirect(route('verification.notice'));
        $this->assertAuthenticatedAs($user);
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->get(route('game'))->assertRedirect(route('verification.notice'));

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(30),
            ['id' => $user->id, 'hash' => sha1($user->email)],
        );

        $this->get($verificationUrl)->assertRedirect(route('game'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->get(route('game'))->assertOk();
    }

    public function test_registration_validates_password_confirmation_and_unique_email(): void
    {
        User::factory()->create(['email' => 'commander@example.com']);

        $this->from(route('register'))
            ->post(route('register.store'), [
                'name' => 'Commander',
                'email' => 'commander@example.com',
                'password' => 'correct-horse-battery',
                'password_confirmation' => 'wrong-password',
            ])
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_oauth_redirect_reports_missing_provider_configuration(): void
    {
        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
        ]);

        $this->get(route('oauth.redirect', 'google'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('oauth');
    }

    public function test_verified_google_identity_creates_a_verified_account(): void
    {
        $this->fakeGoogleIdentity('commander@example.com');

        $this->get(route('oauth.callback', 'google'))
            ->assertRedirect(route('game'));

        $user = User::where('email', 'commander@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_user_id' => 'google-commander',
        ]);
    }

    public function test_oauth_does_not_automatically_link_an_existing_email_account(): void
    {
        $user = User::factory()->create(['email' => 'commander@example.com']);
        $this->fakeGoogleIdentity('commander@example.com');

        $this->get(route('oauth.callback', 'google'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('oauth');

        $this->assertGuest();
        $this->assertDatabaseMissing('social_accounts', ['user_id' => $user->id]);
    }

    private function fakeGoogleIdentity(string $email): void
    {
        config([
            'services.google.client_id' => 'test-client',
            'services.google.client_secret' => 'test-secret',
        ]);

        $identity = SocialiteUser::fake([
            'id' => 'google-commander',
            'name' => 'Commander',
            'email' => $email,
            'email_verified' => true,
        ]);
        $provider = \Mockery::mock(AbstractProvider::class);
        $provider->shouldReceive('scopes')
            ->once()
            ->with(['openid', 'email', 'profile'])
            ->andReturnSelf();
        $provider->shouldReceive('user')->once()->andReturn($identity);

        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);
    }
}
