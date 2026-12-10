<?php

namespace Tests\Feature;

use App\Game\DailyChallenge;
use App\Game\Engine;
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

    public function test_capitals_and_fog_can_be_chosen_and_fog_hides_far_armies(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/game')->assertSee('Capitals')->assertSee('Fog of war');

        $this->post('/games', ['opponents' => 2, 'rules' => ['capitals', 'fog']])->assertRedirect();
        $game = Game::firstOrFail();
        $this->assertSame(['capitals', 'fog'], $game->state['rules']);

        $engine = $game->engine();
        $visible = $engine->visibleTo(0);
        $hidden = array_values(array_diff($engine->map->ids(), array_keys($visible)));
        $this->assertNotEmpty($hidden);

        $page = $this->get("/games/{$game->id}")->assertOk()->assertSee('Campaign rules')->assertSee('class="capital"', false);
        preg_match('/window\.board = (\{.*?\});/', $page->getContent(), $m);
        $board = json_decode($m[1], true);
        $this->assertNull($board['armies'][$hidden[0]], 'hidden counts never reach the browser');
        $this->assertSame($engine->state['armies'][array_key_first($visible)], $board['armies'][array_key_first($visible)]);
        $this->assertCount(3, $board['capitals']);

        $this->post('/games', ['opponents' => 1, 'rules' => ['nukes']])->assertSessionHasErrors('rules.0');
    }

    public function test_finished_solo_game_offers_a_rematch_with_the_same_setup(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/games', ['opponents' => 2, 'map' => 'frontier', 'difficulty' => 'hard', 'rules' => ['fog']]);
        $game = Game::firstOrFail();
        $state = $game->state;
        $state['winner'] = 1;
        $state['phase'] = 'over';
        $game->update(['state' => $state, 'status' => 'lost']);

        $page = $this->get("/games/{$game->id}")->assertOk()->assertSee('Rematch');
        $this->assertStringContainsString('name="map" value="frontier"', $page->getContent());

        $this->post('/games', ['opponents' => 2, 'map' => 'frontier', 'difficulty' => 'hard', 'rules' => ['fog']])->assertRedirect();
        $rematch = Game::latest('id')->first();
        $this->assertSame(['frontier', 'hard', ['fog'], 3], [$rematch->state['map'], $rematch->state['difficulty'], $rematch->state['rules'], count($rematch->state['players'])]);
    }

    public function test_finished_games_have_a_round_by_round_replay(): void
    {
        $engine = Engine::newGame('Bot', 2, map: 'frontier');
        $engine->state['players'][0]['ai'] = true;
        for ($i = 0; $i < 80 && ! $engine->isOver(); $i++) {
            $engine->runAi(simulate: true);
        }
        $last = end($engine->state['history']);
        $this->assertSame(18, strlen($last['owners']));
        $this->assertSame((string) $engine->state['winner'], count_chars($last['owners'], 3), 'the winner owns everything at the end');

        $user = User::factory()->create();
        $game = new Game(['user_id' => $user->id]);
        $game->syncFrom($engine);
        $this->actingAs($user)->get("/games/{$game->id}")->assertOk()->assertSee('Replay')->assertSee('replay-round', false);
    }

    public function test_how_to_play_page_is_public_and_linked(): void
    {
        $this->get('/how-to-play')->assertOk()->assertSee('Reinforce')->assertSee('Secret missions');
        $this->get('/game')->assertSee(route('how-to-play'));
    }

    public function test_daily_challenge_deals_everyone_the_same_start_and_ranks_wins(): void
    {
        [$one, $two] = User::factory()->count(2)->create();
        $this->get('/game')->assertSee('Daily challenge');

        $this->actingAs($one)->post('/daily')->assertRedirect();
        $this->actingAs($two)->post('/daily')->assertRedirect();
        [$a, $b] = Game::orderBy('id')->get()->all();

        $this->assertSame(now()->toDateString(), $a->state['daily']);
        $this->assertSame($a->state['owners'], $b->state['owners'], 'same deal for everyone');
        $this->assertSame($a->state['armies'], $b->state['armies']);
        $this->assertSame(DailyChallenge::today()->setup()['map'], $a->state['map']);

        foreach ([[$a, 9], [$b, 7]] as [$game, $round]) {
            $game->update(['status' => 'won', 'state' => ['round' => $round, 'winner' => 0] + $game->state]);
        }
        $this->assertSame([[$two->name, 7], [$one->name, 9]], array_map(fn ($l) => [$l['name'], $l['rounds']], DailyChallenge::today()->leaders()));
        $this->get('/game')->assertSeeInOrder(['Fastest today', $two->name, '7 rounds', $one->name]);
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

    public function test_solo_campaign_is_lost_when_the_player_is_eliminated_and_shows_a_report(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/games', ['opponents' => 1, 'map' => 'frontier']);
        $game = Game::firstOrFail();

        $engine = $game->engine();
        $engine->state['players'][0]['alive'] = false;
        $engine->state['stats'][0]['out_round'] = 3;
        $engine->state['history'][] = ['round' => 2, 'territories' => [5, 13]];
        $game->syncFrom($engine);

        $this->assertSame('lost', $game->fresh()->status);
        $this->get("/games/{$game->id}")->assertOk()
            ->assertSee('You were eliminated in round 3')
            ->assertSee('Campaign report')
            ->assertSee('Territories held, by round');
    }

    /**
     * The board's behaviour lives in inline scripts; a syntax error silently
     * disables all of it, so parse every script in each phase with Node.
     */
    public function test_board_scripts_parse_in_every_phase(): void
    {
        $node = trim((string) shell_exec('command -v node'));
        if ($node === '') {
            $this->markTestSkipped('node is not installed');
        }

        $user = User::factory()->create();
        $this->actingAs($user)->post('/games', ['opponents' => 2]);
        $game = Game::firstOrFail();
        $pages = [$this->get("/games/{$game->id}")->getContent()];

        $land = array_search(0, $game->state['owners'], true);
        $this->post("/games/{$game->id}/act", ['action' => 'place', 'territory' => $land, 'count' => $game->state['reserve']]);
        $pages[] = $this->get("/games/{$game->id}")->getContent();
        $this->post("/games/{$game->id}/act", ['action' => 'end_attack']);
        $pages[] = $this->get("/games/{$game->id}")->getContent();
        $pages[] = $this->get('/game')->getContent();

        foreach ($pages as $i => $html) {
            preg_match_all('#<script>(.*?)</script>#s', $html, $m);
            $this->assertNotEmpty($m[1]);
            foreach ($m[1] as $j => $js) {
                $file = tempnam(sys_get_temp_dir(), 'board').'.js';
                file_put_contents($file, $js);
                exec(escapeshellarg($node).' --check '.escapeshellarg($file).' 2>&1', $out, $code);
                unlink($file);
                $this->assertSame(0, $code, "page $i script $j: ".implode("\n", $out));
            }
        }
    }

    public function test_lobby_lists_campaigns(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/games', ['opponents' => 3]);

        $this->get('/game')->assertOk()->assertSee('Campaign #');
    }
}
