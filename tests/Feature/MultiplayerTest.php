<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\User;
use App\Notifications\YourTurn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MultiplayerTest extends TestCase
{
    use RefreshDatabase;

    private function createGame(User $host, array $overrides = []): Game
    {
        $this->actingAs($host)->post('/multiplayer', $overrides + ['map' => 'frontier', 'seats' => 2, 'ai' => 0])->assertRedirect();

        return Game::latest('id')->firstOrFail();
    }

    private function startedGame(): array
    {
        [$host, $friend] = User::factory()->count(2)->create();
        $game = $this->createGame($host);
        $this->actingAs($friend)->post("/join/{$game->invite_code}")->assertRedirect("/games/{$game->id}");
        $this->actingAs($host)->post("/games/{$game->id}/start")->assertRedirect("/games/{$game->id}");

        return [$host, $friend, $game->fresh()];
    }

    public function test_host_creates_a_waiting_room_with_an_invite_link(): void
    {
        $host = User::factory()->create(['name' => 'Hosty']);
        $game = $this->createGame($host);

        $this->assertSame('waiting', $game->status);
        $this->assertSame('multi', $game->mode);
        $this->assertNotEmpty($game->invite_code);
        $this->assertSame(['Hosty'], $game->players->pluck('name')->all());

        $this->get("/games/{$game->id}")->assertOk()->assertSee($game->invite_code)->assertSee('Start now');
        $this->get('/game')->assertSee('Waiting for players');
    }

    public function test_friends_join_by_link_and_host_starts_the_game(): void
    {
        [$host, $friend, $game] = $this->startedGame();

        $this->assertSame('active', $game->status);
        $this->assertCount(2, $game->state['players']);
        $this->assertFalse($game->state['players'][1]['ai']);
        $this->assertSame($friend->name, $game->state['players'][1]['name']);
        $this->assertSame([0, 1], $game->players->pluck('seat')->all());

        $this->actingAs($friend)->get("/games/{$game->id}")->assertOk()->assertSee('Waiting for')->assertSee('(you)');
        $this->actingAs($host)->get("/games/{$game->id}")->assertOk()->assertSee('Your turn');
    }

    public function test_the_next_player_is_emailed_when_their_turn_comes(): void
    {
        Notification::fake();
        [$host, $friend, $game] = $this->startedGame();
        Notification::assertNotSentTo($host, YourTurn::class); // the host just pressed Start: they're already here

        $hostLand = array_search(0, $game->state['owners'], true);
        $this->actingAs($host)->post("/games/{$game->id}/act", ['action' => 'place', 'territory' => $hostLand, 'count' => $game->state['reserve']]);
        Notification::assertNotSentTo($friend, YourTurn::class);
        $this->post("/games/{$game->id}/act", ['action' => 'end_turn'])->assertSessionHasNoErrors();

        Notification::assertSentTo($friend, YourTurn::class, fn (YourTurn $n) => $n->mover === $host->name);
    }

    public function test_turn_emails_respect_the_opt_out_and_fast_time_limits(): void
    {
        Notification::fake();
        [$host, $friend] = User::factory()->count(2)->create();
        $host->forceFill(['notify_turns' => false])->save();
        $game = $this->createGame($host);
        $this->actingAs($friend)->post("/join/{$game->invite_code}");
        $this->actingAs($host)->post("/games/{$game->id}/start");
        Notification::assertNothingSent();

        $fast = $this->createGame($friend, ['turn_minutes' => 5]);
        $this->actingAs($host)->post("/join/{$fast->invite_code}");
        $this->actingAs($friend)->post("/games/{$fast->id}/start");
        Notification::assertNothingSent();
    }

    public function test_host_picks_the_ai_difficulty(): void
    {
        $game = $this->createGame(User::factory()->create(), ['ai' => 1, 'difficulty' => 'hard']);
        $this->assertSame('hard', $game->settings['difficulty']);
        $this->get('/game')->assertSee('mp-difficulty', false);
    }

    public function test_seated_players_can_chat_and_outsiders_cannot(): void
    {
        [$host, $friend, $game] = $this->startedGame();

        $this->actingAs($friend)->postJson("/games/{$game->id}/messages", ['body' => '  Truce   until round 5? <b>yes</b> '])
            ->assertCreated()
            ->assertJsonPath('message.body', 'Truce until round 5? <b>yes</b>')
            ->assertJsonPath('message.seat', 1);
        $this->actingAs($host)->postJson("/games/{$game->id}/messages", ['body' => 'Deal.'])->assertCreated();

        $all = $this->actingAs($host)->getJson("/games/{$game->id}/messages")->assertOk()->json('messages');
        $this->assertSame(['Truce until round 5? <b>yes</b>', 'Deal.'], array_column($all, 'body'));
        $this->assertSame(['Deal.'], array_column($this->getJson("/games/{$game->id}/messages?after={$all[0]['id']}")->json('messages'), 'body'));

        $this->actingAs(User::factory()->create())->postJson("/games/{$game->id}/messages", ['body' => 'hi'])->assertNotFound();
        $this->actingAs($host)->postJson("/games/{$game->id}/messages", ['body' => str_repeat('x', 301)])->assertUnprocessable();
        $this->get("/games/{$game->id}")->assertSee('Table talk');
    }

    public function test_only_the_player_whose_turn_it_is_can_move(): void
    {
        [$host, $friend, $game] = $this->startedGame();
        $friendLand = array_search(1, $game->state['owners'], true);
        $hostLand = array_search(0, $game->state['owners'], true);

        $this->actingAs($friend)->post("/games/{$game->id}/act", ['action' => 'place', 'territory' => $friendLand, 'count' => 1])
            ->assertSessionHasErrors('game');

        $this->actingAs($host)->post("/games/{$game->id}/act", ['action' => 'place', 'territory' => $hostLand, 'count' => $game->state['reserve']]);
        $this->actingAs($host)->post("/games/{$game->id}/act", ['action' => 'end_turn'])->assertSessionHasNoErrors();

        $game->refresh();
        $this->assertSame(1, $game->state['turn'], 'the human friend plays next, not the AI');
        $this->actingAs($friend)->post("/games/{$game->id}/act", ['action' => 'place', 'territory' => $friendLand, 'count' => $game->state['reserve']])
            ->assertSessionHasNoErrors();
    }

    public function test_version_endpoint_changes_when_someone_moves(): void
    {
        [$host, $friend, $game] = $this->startedGame();
        $before = $this->actingAs($friend)->getJson("/games/{$game->id}/version")->assertOk()->json('version');

        $land = array_search(0, $game->state['owners'], true);
        $this->actingAs($host)->post("/games/{$game->id}/act", ['action' => 'place', 'territory' => $land, 'count' => 1]);

        $this->assertGreaterThan($before, $this->actingAs($friend)->getJson("/games/{$game->id}/version")->json('version'));
    }

    public function test_guests_can_join_and_ai_fills_extra_seats(): void
    {
        $host = User::factory()->create();
        $game = $this->createGame($host, ['seats' => 3, 'ai' => 2]);

        auth()->logout();
        $this->flushSession();
        $this->get("/join/{$game->invite_code}")->assertOk()->assertSee('commander name');
        $this->post("/join/{$game->invite_code}", ['name' => 'Wanderer'])->assertRedirect("/games/{$game->id}");
        $this->get("/games/{$game->id}")->assertOk()->assertSee('Waiting for the host');

        $this->actingAs($host)->post("/games/{$game->id}/start");
        $players = $game->fresh()->state['players'];
        $this->assertSame([false, false, true, true], array_column($players, 'ai'));
        $this->assertSame('Wanderer', $players[1]['name']);
    }

    public function test_full_or_started_games_cannot_be_joined(): void
    {
        [, , $game] = $this->startedGame();
        $late = User::factory()->create();

        $this->actingAs($late)->get("/join/{$game->invite_code}")->assertOk()->assertSee('already started');
        $this->actingAs($late)->post("/join/{$game->invite_code}")->assertSessionHasErrors('game');
        $this->actingAs($late)->get("/games/{$game->id}")->assertNotFound();
        $this->actingAs($late)->getJson("/games/{$game->id}/version")->assertNotFound();
    }

    public function test_host_can_hand_an_absent_player_to_the_ai(): void
    {
        [$host, $friend, $game] = $this->startedGame();

        $this->actingAs($friend)->post("/games/{$game->id}/seats/1/ai")->assertNotFound(); // only the host
        $this->actingAs($host)->post("/games/{$game->id}/seats/1/ai")->assertRedirect();

        $game->refresh();
        $this->assertTrue($game->state['players'][1]['ai']);
        $this->actingAs($friend)->get("/games/{$game->id}")->assertNotFound();
    }

    public function test_leaving_mid_game_hands_the_seat_to_the_ai_and_play_continues(): void
    {
        [$host, $friend, $game] = $this->startedGame();
        $land = array_search(0, $game->state['owners'], true);
        $this->actingAs($host)->post("/games/{$game->id}/act", ['action' => 'place', 'territory' => $land, 'count' => $game->state['reserve']]);
        $this->actingAs($host)->post("/games/{$game->id}/act", ['action' => 'end_turn']);
        $this->assertSame(1, $game->fresh()->state['turn']);

        $this->actingAs($friend)->post("/games/{$game->id}/leave")->assertRedirect('/game');

        $game->refresh();
        $this->assertTrue($game->state['players'][1]['ai']);
        $this->assertTrue($game->state['turn'] === 0 || $game->status === 'finished', 'the AI played the leaver\'s turn');
    }

    public function test_seats_are_renumbered_when_someone_leaves_the_waiting_room(): void
    {
        $host = User::factory()->create();
        [$a, $b] = User::factory()->count(2)->create();
        $game = $this->createGame($host, ['seats' => 3]);
        $this->actingAs($a)->post("/join/{$game->invite_code}");
        $this->actingAs($b)->post("/join/{$game->invite_code}");
        $this->actingAs($a)->post("/games/{$game->id}/leave");

        $this->actingAs($host)->post("/games/{$game->id}/start");
        $game->refresh();

        $this->assertSame([0, 1], $game->players->pluck('seat')->all());
        $this->assertSame($b->name, $game->state['players'][1]['name']);
        $this->actingAs($b)->get("/games/{$game->id}")->assertOk()->assertSee('(you)');
    }

    public function test_a_guest_seat_moves_to_the_account_on_sign_in(): void
    {
        $host = User::factory()->create();
        $game = $this->createGame($host);
        auth()->logout();
        $this->flushSession();
        $this->post("/join/{$game->invite_code}", ['name' => 'Soon Registered']);

        $user = User::factory()->create(['password' => 'correct-horse-battery']);
        $this->post('/login', ['email' => $user->email, 'password' => 'correct-horse-battery']);

        $this->assertSame($user->id, $game->players()->where('seat', 1)->value('user_id'));
    }

    public function test_seat_limits_are_validated(): void
    {
        $host = User::factory()->create();
        $this->actingAs($host)->post('/multiplayer', ['map' => 'world', 'seats' => 4, 'ai' => 3])->assertSessionHasErrors('ai');
        $this->post('/multiplayer', ['map' => 'world', 'seats' => 1, 'ai' => 0])->assertSessionHasErrors('seats');
        $this->assertSame(0, Game::count());
    }

    public function test_stalled_turns_can_be_handed_to_the_ai_after_the_time_limit(): void
    {
        [$host, $friend] = User::factory()->count(2)->create();
        $game = $this->createGame($host, ['turn_minutes' => 5]);
        $this->actingAs($friend)->post("/join/{$game->invite_code}");
        $this->actingAs($host)->post("/games/{$game->id}/start");
        $game->refresh();
        $this->assertSame(0, $game->state['turn']);

        $this->actingAs($friend)->get("/games/{$game->id}")->assertSee('data-deadline', false);
        $this->actingAs($friend)->post("/games/{$game->id}/skip")->assertSessionHasErrors('game');
        $this->assertSame(0, $game->fresh()->state['turn'], 'too early to skip');

        $state = $game->state;
        $state['turn_started_at'] = time() - 6 * 60;
        $game->update(['state' => $state]);

        $this->actingAs($friend)->post("/games/{$game->id}/skip")->assertSessionHasNoErrors();
        $game->refresh();
        $this->assertSame(1, $game->state['turn'], 'the AI played the host\'s turn and passed it on');
        $this->assertFalse($game->state['players'][0]['ai'], 'the host keeps their seat');
        $this->assertStringContainsString('ran out of time', json_encode($game->state['log']));
    }

    public function test_games_without_a_time_limit_cannot_be_skipped(): void
    {
        [, $friend, $game] = $this->startedGame();
        $this->actingAs($friend)->post("/games/{$game->id}/skip")->assertSessionHasErrors('game');
    }
}
