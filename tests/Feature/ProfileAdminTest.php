<?php

namespace Tests\Feature;

use App\Http\Controllers\ProfileController;
use App\Models\Game;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class ProfileAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_shows_record_and_saves_details(): void
    {
        $user = User::factory()->create(['name' => 'Old Name']);
        $this->actingAs($user)->post(route('games.store'), ['opponents' => 1]);

        $this->get(route('profile'))->assertOk()->assertSee('campaigns')->assertSee('Connected sign-ins');

        $this->patch(route('profile.update'), ['name' => 'New Name', 'email' => $user->email])
            ->assertSessionHas('status', 'Profile saved.');
        $this->assertSame('New Name', $user->fresh()->name);
    }

    public function test_leaderboard_ranks_commanders_by_victories(): void
    {
        [$ace, $rookie] = User::factory()->count(2)->create();
        $won = ['map' => 'world', 'winner' => 0, 'players' => [['alive' => true], ['alive' => false]]];
        $lost = ['map' => 'world', 'winner' => 1, 'players' => [['alive' => false], ['alive' => true]]];
        foreach ([[$ace, $won], [$ace, $won], [$ace, $lost], [$rookie, $won]] as [$user, $state]) {
            Game::create(['user_id' => $user->id, 'status' => 'won', 'mode' => 'solo', 'state' => $state]);
        }

        $this->get(route('leaderboard'))->assertOk()->assertSeeInOrder([$ace->name, '2', '1', '67%', $rookie->name, '100%']);
    }

    public function test_medals_are_earned_from_victories(): void
    {
        $user = User::factory()->create();
        $state = ['map' => 'world', 'winner' => 0, 'round' => 10, 'difficulty' => 'hard', 'rules' => ['fog'],
            'players' => [['alive' => true], ['alive' => false], ['alive' => false]]];
        Game::create(['user_id' => $user->id, 'status' => 'won', 'mode' => 'solo', 'state' => $state]);

        $medals = array_keys(ProfileController::record($user)['medals']);
        $this->assertEqualsCanonicalizing(['first', 'hard', 'blitz', 'fog'], $medals);
        $this->actingAs($user)->get(route('profile'))->assertSee('Iron will')->assertSee('4 / 10');
    }

    public function test_changing_email_requires_verifying_it_again(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->patch(route('profile.update'), ['name' => $user->name, 'email' => 'new@example.com'])
            ->assertRedirect(route('verification.notice'));

        $this->assertNull($user->fresh()->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_password_change_needs_the_current_password(): void
    {
        $user = User::factory()->create(['password' => 'old-password-123']);

        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'wrong', 'password' => 'new-password-123', 'password_confirmation' => 'new-password-123',
        ])->assertSessionHasErrors('current_password');

        $this->put(route('profile.password'), [
            'current_password' => 'old-password-123', 'password' => 'new-password-123', 'password_confirmation' => 'new-password-123',
        ])->assertSessionHasNoErrors();
    }

    public function test_oauth_only_user_can_set_a_password_but_not_drop_their_only_sign_in(): void
    {
        $user = User::factory()->create(['password' => null]);
        SocialAccount::create(['user_id' => $user->id, 'provider' => 'google', 'provider_user_id' => 'g-1']);

        $this->actingAs($user)->delete(route('profile.disconnect', 'google'))->assertSessionHasErrors('oauth');
        $this->assertDatabaseCount('social_accounts', 1);

        $this->put(route('profile.password'), ['password' => 'new-password-123', 'password_confirmation' => 'new-password-123'])
            ->assertSessionHasNoErrors();
        $this->delete(route('profile.disconnect', 'google'))->assertSessionHas('status');
        $this->assertDatabaseCount('social_accounts', 0);
    }

    public function test_account_deletion_requires_the_password(): void
    {
        $user = User::factory()->create(['password' => 'secret-password']);

        $this->actingAs($user)->delete(route('profile.destroy'), ['confirm' => 'nope'])->assertSessionHasErrors('confirm');
        $this->delete(route('profile.destroy'), ['confirm' => 'secret-password'])->assertRedirect(route('home'));

        $this->assertGuest();
        $this->assertModelMissing($user);
    }

    public function test_signed_in_user_links_a_provider_from_the_callback(): void
    {
        $user = User::factory()->create();
        $this->fakeGoogle('someone-else@example.com');

        $this->actingAs($user)->get(route('oauth.callback', 'google'))
            ->assertRedirect(route('profile'))
            ->assertSessionHas('status', 'Google connected.');

        $this->assertDatabaseHas('social_accounts', ['user_id' => $user->id, 'provider' => 'google', 'provider_user_id' => 'google-commander']);
    }

    public function test_a_provider_account_cannot_be_linked_to_two_users(): void
    {
        SocialAccount::create(['user_id' => User::factory()->create()->id, 'provider' => 'google', 'provider_user_id' => 'google-commander']);
        $this->fakeGoogle('x@example.com');

        $this->actingAs(User::factory()->create())->get(route('oauth.callback', 'google'))
            ->assertRedirect(route('profile'))
            ->assertSessionHasErrors('oauth');
    }

    public function test_an_expired_oauth_state_is_a_friendly_error_not_a_crash(): void
    {
        config(['services.google.client_id' => 'id', 'services.google.client_secret' => 'secret']);
        $provider = \Mockery::mock(AbstractProvider::class);
        $provider->shouldReceive('scopes')->andReturnSelf();
        $provider->shouldReceive('user')->andThrow(new InvalidStateException);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get(route('oauth.callback', 'google'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('oauth');
    }

    public function test_sign_in_page_only_offers_configured_providers(): void
    {
        config(['services.google.client_id' => null, 'services.nikniq.client_id' => null]);
        $this->get(route('login'))->assertOk()->assertDontSee('Continue with');

        config(['services.google.client_id' => 'id', 'services.google.client_secret' => 'secret']);
        $this->get(route('login'))->assertSee('Continue with Google')->assertDontSee('Continue with Nikniq');
    }

    public function test_nikniq_endpoints_are_discovered_from_the_issuer(): void
    {
        config([
            'services.nikniq.client_id' => 'id', 'services.nikniq.client_secret' => 'secret', 'services.nikniq.issuer' => 'https://id.example.test',
            'services.nikniq.authorization_url' => null, 'services.nikniq.token_url' => null, 'services.nikniq.user_url' => null,
        ]);
        Http::fake(['id.example.test/.well-known/openid-configuration' => Http::response([
            'authorization_endpoint' => 'https://id.example.test/authorize',
            'token_endpoint' => 'https://id.example.test/token',
            'userinfo_endpoint' => 'https://id.example.test/userinfo',
        ])]);

        $response = $this->get(route('oauth.redirect', 'nikniq'));

        $this->assertStringStartsWith('https://id.example.test/authorize?', $response->headers->get('Location'));
        $this->assertStringContainsString('code_challenge=', $response->headers->get('Location'));
    }

    public function test_admin_area_is_for_admins_only(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertForbidden();

        $admin = User::factory()->create(['is_admin' => true]);
        Game::create(['status' => 'active', 'mode' => 'solo', 'guest_token' => 'g', 'state' => null]);
        $this->actingAs($admin);
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Commanders');
        $this->get(route('admin.users', ['q' => $admin->email]))->assertOk()->assertSee($admin->email);
        $this->get(route('admin.users.show', $admin))->assertOk();
        $this->get(route('admin.games', ['mode' => 'solo']))->assertOk()->assertSee('Guest');
    }

    public function test_admin_can_suspend_and_suspended_users_are_signed_out(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $player = User::factory()->create();

        $this->actingAs($admin)->patch(route('admin.users.update', $player), ['action' => 'suspend'])->assertSessionHas('status');
        $this->assertTrue($player->fresh()->isSuspended());

        $this->actingAs($player->fresh())->get(route('game'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_admin_cannot_suspend_or_delete_themselves(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        $this->patch(route('admin.users.update', $admin), ['action' => 'suspend'])->assertSessionHasErrors('user');
        $this->delete(route('admin.users.destroy', $admin))->assertSessionHasErrors('user');
        $this->assertFalse($admin->fresh()->isSuspended());
    }

    public function test_admin_can_delete_users_and_games(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $player = User::factory()->create();
        $game = Game::create(['status' => 'active', 'mode' => 'solo', 'user_id' => $player->id, 'state' => null]);

        $this->delete(route('admin.games.destroy', $game))->assertSessionHas('status');
        $this->assertModelMissing($game);
        $this->delete(route('admin.users.destroy', $player))->assertRedirect(route('admin.users'));
        $this->assertModelMissing($player);
    }

    public function test_user_admin_command_grants_and_revokes(): void
    {
        $user = User::factory()->create(['email' => 'boss@example.com']);

        $this->artisan('user:admin', ['email' => 'BOSS@example.com'])->assertSuccessful();
        $this->assertTrue($user->fresh()->is_admin);
        $this->artisan('user:admin', ['email' => 'boss@example.com', '--revoke' => true])->assertSuccessful();
        $this->assertFalse($user->fresh()->is_admin);
    }

    private function fakeGoogle(string $email): void
    {
        config(['services.google.client_id' => 'id', 'services.google.client_secret' => 'secret']);
        $provider = \Mockery::mock(AbstractProvider::class);
        $provider->shouldReceive('scopes')->andReturnSelf();
        $provider->shouldReceive('user')->andReturn(SocialiteUser::fake([
            'id' => 'google-commander', 'name' => 'Commander', 'email' => $email, 'email_verified' => true,
        ]));
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }
}
