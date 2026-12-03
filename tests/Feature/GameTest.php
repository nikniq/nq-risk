<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GameTest extends TestCase
{
    use RefreshDatabase;

    public function test_unverified_users_cannot_start_games(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->post('/games', ['opponents' => 2])->assertRedirect('/email/verify');
    }

    public function test_verified_user_can_start_and_play_a_game(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/games', ['opponents' => 2])->assertRedirect();
        $game = Game::firstOrFail();
        $this->assertSame($user->id, $game->user_id);

        $this->get("/games/{$game->id}")->assertOk()->assertSee('Your turn')->assertSee('Frostholm');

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

    public function test_lobby_lists_campaigns(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/games', ['opponents' => 3]);

        $this->get('/game')->assertOk()->assertSee('Campaign #');
    }
}
