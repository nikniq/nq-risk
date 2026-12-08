<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class GameTest extends TestCase
{
    use RefreshDatabase;

    public function test_unverified_users_cannot_start_games(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->post('/games', ['opponents' => 2])->assertRedirect('/email/verify');
    }

    public function test_guests_can_start_and_play_a_game(): void
    {
        $this->get('/')->assertSee('Play now');
        $this->get('/game')->assertOk()->assertSee('playing as a guest');

        $this->post('/games', ['opponents' => 1])->assertRedirect();
        $game = Game::firstOrFail();
        $this->assertNull($game->user_id);
        $this->assertNotNull($game->guest_token);

        $this->get("/games/{$game->id}")->assertOk()->assertSee('Guest campaign');
        $territory = array_search(0, $game->state['owners'], true);
        $this->post("/games/{$game->id}/act", ['action' => 'place', 'territory' => $territory, 'count' => $game->state['reserve']])
            ->assertRedirect("/games/{$game->id}");
        $this->assertSame('attack', $game->fresh()->state['phase']);
        $this->get('/game')->assertSee("Campaign #{$game->id}");
    }

    public function test_guests_cannot_open_another_guests_game(): void
    {
        $this->post('/games', ['opponents' => 1]);
        $game = Game::firstOrFail();

        $this->flushSession();
        $this->get("/games/{$game->id}")->assertNotFound();
        $this->post("/games/{$game->id}/act", ['action' => 'end_turn'])->assertNotFound();
        $this->get('/game')->assertDontSee("Campaign #{$game->id}");
    }

    public function test_signed_in_users_cannot_open_guest_games(): void
    {
        $this->post('/games', ['opponents' => 1]);
        $game = Game::firstOrFail();
        $this->flushSession();

        $this->actingAs(User::factory()->create())->get("/games/{$game->id}")->assertNotFound();
    }

    public function test_guest_games_move_to_the_account_on_sign_in(): void
    {
        $user = User::factory()->create(['password' => 'correct-horse-battery']);
        $this->post('/games', ['opponents' => 1]);
        $game = Game::firstOrFail();

        $this->post('/login', ['email' => $user->email, 'password' => 'correct-horse-battery'])->assertRedirect();

        $this->assertSame($user->id, $game->fresh()->user_id);
        $this->assertNull($game->fresh()->guest_token);
        $this->get("/games/{$game->id}")->assertOk();
    }

    public function test_guest_games_move_to_a_new_account_on_registration(): void
    {
        Notification::fake();
        $this->post('/games', ['opponents' => 1]);
        $game = Game::firstOrFail();

        $this->post('/register', [
            'name' => 'Newcomer', 'email' => 'new@example.com',
            'password' => 'correct-horse-battery', 'password_confirmation' => 'correct-horse-battery',
        ]);

        $this->assertSame(User::where('email', 'new@example.com')->value('id'), $game->fresh()->user_id);
    }

    public function test_stale_guest_games_are_pruned_but_account_games_are_kept(): void
    {
        $this->post('/games', ['opponents' => 1]);
        $guest = Game::firstOrFail();
        $owned = Game::create(['user_id' => User::factory()->create()->id, 'status' => 'active', 'state' => $guest->state]);
        Game::query()->update(['updated_at' => now()->subDays(31)]);

        $this->artisan('model:prune', ['--model' => Game::class])->assertSuccessful();

        $this->assertModelMissing($guest);
        $this->assertModelExists($owned);
    }

    public function test_verified_user_can_start_and_play_a_game(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/games', ['opponents' => 2])->assertRedirect();
        $game = Game::firstOrFail();
        $this->assertSame($user->id, $game->user_id);

        $this->get("/games/{$game->id}")->assertOk()->assertSee('Your turn')->assertSee('Alaska');

        $state = $game->state;
        $territory = array_search(0, $state['owners'], true);
        $this->post("/games/{$game->id}/act", ['action' => 'place', 'territory' => $territory, 'count' => $state['reserve']])
            ->assertRedirect("/games/{$game->id}");

        $game->refresh();
        $this->assertSame('attack', $game->state['phase']);
        $this->assertSame($state['armies'][$territory] + $state['reserve'], $game->state['armies'][$territory]);

        $this->post("/games/{$game->id}/act", ['action' => 'end_turn'])->assertRedirect();
        $game->refresh();
        // AI players have played; it's the human's turn again (or the game ended).
        $this->assertTrue($game->state['turn'] === 0 || $game->status !== 'active');
        $this->assertGreaterThan(1, $game->state['round']);
    }

    public function test_batch_placement_and_selection_is_remembered(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/games', ['opponents' => 1]);
        $game = Game::firstOrFail();
        [$a, $b] = array_keys(array_filter($game->state['owners'], fn ($o) => $o === 0));
        $reserve = $game->state['reserve'];

        $this->post("/games/{$game->id}/act", ['action' => 'place_many', 'placements' => [$a => 1, $b => $reserve - 1]])
            ->assertRedirect("/games/{$game->id}");
        $this->assertSame('attack', $game->fresh()->state['phase']);

        $this->post("/games/{$game->id}/act", ['action' => 'attack', 'from' => $a, 'to' => $a]) // illegal, but shape is valid
            ->assertSessionHasErrors('game');
        $this->get("/games/{$game->id}")->assertOk()->assertSee('Attack once')->assertSee('Blitz');
    }

    public function test_illegal_moves_are_rejected_with_an_error(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/games', ['opponents' => 1]);
        $game = Game::firstOrFail();
        $enemy = array_search(1, $game->state['owners'], true);

        $this->from("/games/{$game->id}")
            ->post("/games/{$game->id}/act", ['action' => 'place', 'territory' => $enemy, 'count' => 1])
            ->assertRedirect("/games/{$game->id}")
            ->assertSessionHasErrors('game');
    }

    public function test_players_cannot_see_other_players_games(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner)->post('/games', ['opponents' => 1]);
        $game = Game::firstOrFail();

        $intruder = User::factory()->create();
        $this->actingAs($intruder)->get("/games/{$game->id}")->assertNotFound();
        $this->actingAs($intruder)->post("/games/{$game->id}/act", ['action' => 'end_turn'])->assertNotFound();
    }

    public function test_difficulty_is_stored_and_shown(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/games', ['opponents' => 1, 'difficulty' => 'hard']);
        $game = Game::firstOrFail();

        $this->assertSame('hard', $game->state['difficulty']);
        $this->get("/games/{$game->id}")->assertOk()->assertSee('Hard')->assertSee('Regions');
        $this->post('/games', ['opponents' => 1, 'difficulty' => 'nightmare'])->assertSessionHasErrors('difficulty');
    }

    public function test_players_can_choose_a_map(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/game')->assertSee('Frontier')->assertSee('Shattered Realms')->assertSee('World');

        $this->post('/games', ['opponents' => 1, 'map' => 'frontier'])->assertRedirect();
        $game = Game::firstOrFail();
        $this->assertSame('frontier', $game->state['map']);
        $this->assertCount(18, $game->state['owners']);
        $this->get("/games/{$game->id}")->assertOk()->assertSee('Frontier')->assertSee('Stormwatch');

        $this->post('/games', ['opponents' => 1, 'map' => 'atlantis'])->assertSessionHasErrors('map');
    }

    public function test_campaigns_from_before_map_choice_play_on_the_realms_map(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/games', ['opponents' => 1, 'map' => 'realms']);
        $game = Game::firstOrFail();
        $state = $game->state;
        unset($state['map'], $state['seq'], $state['mark'], $state['difficulty']);
        $game->update(['state' => $state]);

        $this->get("/games/{$game->id}")->assertOk()->assertSee('Shattered Realms');
        $this->post("/games/{$game->id}/act", ['action' => 'place', 'territory' => array_search(0, $state['owners'], true), 'count' => 1])
            ->assertSessionHasNoErrors();
    }

    public function test_campaigns_on_a_removed_map_are_retired_not_broken(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/games', ['opponents' => 1]);
        $game = Game::firstOrFail();
        $game->update(['state' => ['map' => 'atlantis'] + $game->state]);

        $this->get("/games/{$game->id}")->assertRedirect('/game')->assertSessionHasErrors('game');
        $this->post("/games/{$game->id}/act", ['action' => 'end_turn'])->assertStatus(410);
        $this->get('/game')->assertOk()->assertSee('retired map');
        $this->delete("/games/{$game->id}")->assertRedirect();
        $this->assertModelMissing($game);
    }

    public function test_lobby_lists_campaigns(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/games', ['opponents' => 3]);

        $this->get('/game')->assertOk()->assertSee('Campaign #');
    }
}
