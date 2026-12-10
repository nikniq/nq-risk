<?php

namespace Tests\Unit;

use App\Console\Commands\GameTournament;
use App\Game\Engine;
use App\Game\GameRuleException;
use App\Game\Map;
use App\Game\Odds;
use App\Game\Pieces;
use PHPUnit\Framework\TestCase;

class GameEngineTest extends TestCase
{
    /** Deterministic RNG returning queued values, then falling back to the minimum. */
    private function scripted(array $values): \Closure
    {
        return function (int $min, int $max) use (&$values): int {
            return $values ? array_shift($values) : $min;
        };
    }

    public function test_every_map_is_valid_symmetric_and_connected(): void
    {
        $this->assertContains('world', Map::available());
        $this->assertGreaterThanOrEqual(3, count(Map::available()));

        foreach (Map::all() as $id => $map) {
            foreach ($map->borders as [$a, $b]) {
                $this->assertTrue($map->exists($a) && $map->exists($b), "$id: border $a-$b names an unknown territory");
            }
            foreach ($map->territories as $tid => $t) {
                $this->assertArrayHasKey($t['region'], $map->regions, "$id: $tid has an unknown region");
                $this->assertNotEmpty($map->neighbors($tid), "$id: $tid has no neighbours");
                $this->assertTrue($t['x'] >= 0 && $t['x'] <= $map->width && $t['y'] >= 0 && $t['y'] <= $map->height, "$id: $tid is off the board");
            }
            foreach ([2, 3, 4, 5] as $players) {
                $this->assertGreaterThan(count($map->territories) / $players, $map->armies[$players], "$id: too few armies for $players players");
            }

            $start = $map->ids()[0];
            $seen = [$start => true];
            $queue = [$start];
            while ($queue) {
                foreach ($map->neighbors(array_shift($queue)) as $n) {
                    if (! isset($seen[$n])) {
                        $seen[$n] = true;
                        $queue[] = $n;
                    }
                }
            }
            $this->assertCount(count($map->territories), $seen, "$id is not fully connected");
            $this->assertNotEmpty($map->landShapes());
        }
    }

    public function test_games_finish_on_every_map(): void
    {
        foreach (Map::available() as $map) {
            $engine = Engine::newGame('Bot', 3, map: $map);
            $engine->state['players'][0]['ai'] = true;
            for ($i = 0; $i < 60 && ! $engine->isOver(); $i++) {
                $engine->runAi(simulate: true);
            }
            $this->assertTrue($engine->isOver(), "game on $map did not finish");
            $this->assertSame($map, $engine->state['map']);
        }
    }

    public function test_unknown_map_is_rejected(): void
    {
        $this->expectException(GameRuleException::class);
        Engine::newGame('Tester', 1, map: 'atlantis');
    }

    public function test_new_game_deals_every_territory_with_correct_army_totals(): void
    {
        $engine = Engine::newGame('Tester', 2);
        $state = $engine->state;

        $this->assertCount(count(Map::get('world')->territories), $state['owners']);
        $this->assertSame('reinforce', $state['phase']);
        $this->assertSame(0, $state['turn']);
        foreach ([0, 1, 2] as $p) {
            $total = array_sum(array_map(fn ($t) => $state['armies'][$t], $engine->territoriesOf($p)));
            $this->assertSame(Map::get('world')->armies[3], $total);
        }
        $this->assertCount(38, $state['deck']);
    }

    public function test_reinforcements_include_region_bonus(): void
    {
        $engine = Engine::newGame('Tester', 1);
        foreach (Map::get('world')->ids() as $id) {
            $engine->state['owners'][$id] = 1;
        }
        foreach (Map::get('world')->regionTerritories('oceania') as $id) {
            $engine->state['owners'][$id] = 0;
        }

        // 4 territories → minimum 3, plus Oceania bonus 2.
        $this->assertSame(5, $engine->reinforcementsFor(0));
    }

    public function test_attack_compares_highest_dice_and_defender_wins_ties(): void
    {
        $engine = $this->duel(attackers: 4, defenders: 2);
        $engine->state['phase'] = 'attack';
        // Fresh RNG: attack rolls 6,3,1 → [6,3,1]; defence rolls 3,2 → [3,2]. 6>3, 3>2 → defender loses 2.
        $engine = new Engine($engine->state, $this->scripted([6, 3, 1, 3, 2]));
        $engine->attack('alaska', 'western_canada', 3);

        $this->assertSame(0, $engine->state['owners']['western_canada']);
        $this->assertSame('attack', $engine->state['phase'], 'moving the minimum (3) leaves nothing to choose');
        $this->assertSame(1, $engine->state['armies']['alaska']);
        $this->assertSame(3, $engine->state['armies']['western_canada']);

        $tie = $this->duel(attackers: 3, defenders: 2);
        $tie->state['phase'] = 'attack';
        $tie = new Engine($tie->state, $this->scripted([4, 4, 4, 4]));
        $tie->attack('alaska', 'western_canada', 3);
        $this->assertSame(1, $tie->state['armies']['alaska']);
        $this->assertSame(2, $tie->state['armies']['western_canada']);
    }

    public function test_conquest_with_spare_armies_enters_occupy_phase(): void
    {
        $engine = $this->duel(attackers: 10, defenders: 1);
        $engine->state['phase'] = 'attack';
        $engine = new Engine($engine->state, $this->scripted([6, 6, 6, 1]));
        $engine->attack('alaska', 'western_canada', 3);

        $this->assertSame('occupy', $engine->state['phase']);
        $this->expectException(GameRuleException::class);
        $engine->occupy(2); // below the 3 dice rolled
    }

    public function test_cannot_attack_non_adjacent_or_own_territory(): void
    {
        $engine = $this->duel(attackers: 5, defenders: 1);
        $engine->state['phase'] = 'attack';

        $this->expectException(GameRuleException::class);
        $engine->attack('alaska', 'new_zealand');
    }

    public function test_card_sets(): void
    {
        $engine = Engine::newGame('Tester', 1);
        $engine->state['players'][0]['cards'] = [
            ['territory' => 'alaska', 'symbol' => 'infantry'],
            ['territory' => 'western_canada', 'symbol' => 'infantry'],
            ['territory' => 'wolfmark', 'symbol' => 'cavalry'],
            ['territory' => null, 'symbol' => 'wild'],
        ];

        $this->assertFalse($engine->isValidSet(0, [0, 1, 2]));
        $this->assertTrue($engine->isValidSet(0, [0, 1, 3]));
        $this->assertSame(4, $engine->tradeValue());

        $reserve = $engine->state['reserve'];
        $engine->trade([0, 1, 3]);
        $this->assertSame($reserve + 4, $engine->state['reserve']);
        $this->assertCount(1, $engine->state['players'][0]['cards']);
        $this->assertSame(6, $engine->tradeValue());
    }

    public function test_fortify_requires_connected_path(): void
    {
        $engine = $this->duel(attackers: 5, defenders: 1);
        $engine->state['phase'] = 'fortify';
        // New Zealand is player 0's but cut off once player 1 holds Eastern Australia.
        $engine->state['owners']['east_australia'] = 1;

        $this->expectException(GameRuleException::class);
        $engine->fortify('alaska', 'new_zealand', 1);
    }

    public function test_ai_games_always_finish(): void
    {
        foreach ([1, 2, 4] as $opponents) {
            $engine = Engine::newGame('Bot', $opponents);
            $engine->state['players'][0]['ai'] = true;
            $engine->runAi(simulate: true);
            for ($i = 0; $i < 50 && ! $engine->isOver(); $i++) {
                $engine->runAi(simulate: true);
            }

            $this->assertTrue($engine->isOver(), "game with $opponents opponents did not finish");
            $this->assertCount(1, array_unique($engine->state['owners']));
        }
    }

    public function test_every_difficulty_plays_to_completion(): void
    {
        foreach (Engine::DIFFICULTIES as $difficulty) {
            $engine = Engine::newGame('Bot', 2, difficulty: $difficulty);
            $engine->state['players'][0]['ai'] = true;
            for ($i = 0; $i < 60 && ! $engine->isOver(); $i++) {
                $engine->runAi(simulate: true);
            }

            $this->assertTrue($engine->isOver(), "$difficulty game did not finish");
        }
    }

    public function test_unknown_difficulty_is_rejected(): void
    {
        $this->expectException(GameRuleException::class);
        Engine::newGame('Tester', 1, difficulty: 'nightmare');
    }

    public function test_summary_lists_events_since_the_humans_last_turn(): void
    {
        $engine = Engine::newGame('Tester', 2);
        $engine->place($engine->territoriesOf(0)[0], $engine->state['reserve']);
        $engine->endTurn();
        $engine->runAi();

        $away = array_column($engine->sinceLastTurn(), 'text');
        $this->assertNotEmpty($away);
        $this->assertStringNotContainsString('Tester placed', implode(' ', $away));
        $this->assertStringContainsString(Engine::AI_NAMES[0], implode(' ', $away));
    }

    public function test_region_owners(): void
    {
        $engine = $this->duel(attackers: 2, defenders: 1);

        $owners = $engine->regionOwners();
        $this->assertSame(0, $owners['europe']);
        $this->assertNull($owners['north_america']);
        $this->assertNull($owners['south_america']);
    }

    public function test_place_many_is_all_or_nothing(): void
    {
        $engine = Engine::newGame('Tester', 2);
        [$a, $b] = $engine->territoriesOf(0);
        $reserve = $engine->state['reserve'];
        $before = $engine->state['armies'];

        try {
            $engine->placeMany([$a => 1, $engine->territoriesOf(1)[0] => 1]);
            $this->fail('placing on an enemy territory should fail');
        } catch (GameRuleException) {
            $this->assertSame($before, $engine->state['armies']);
        }

        $this->expectException(GameRuleException::class);
        $engine->placeMany([$a => $reserve, $b => 1]);
    }

    public function test_place_many_spreads_the_reserve_and_ends_reinforcement(): void
    {
        $engine = Engine::newGame('Tester', 2);
        [$a, $b] = $engine->territoriesOf(0);
        $reserve = $engine->state['reserve'];
        $before = $engine->state['armies'];

        $engine->placeMany([$a => 1, $b => $reserve - 1]);

        $this->assertSame($before[$a] + 1, $engine->state['armies'][$a]);
        $this->assertSame($before[$b] + $reserve - 1, $engine->state['armies'][$b]);
        $this->assertSame('attack', $engine->state['phase']);
    }

    public function test_reinforcement_breakdown_names_held_continents(): void
    {
        $engine = $this->duel(attackers: 2, defenders: 1);
        $breakdown = $engine->reinforcementBreakdown(0);

        $this->assertSame(count(Map::get('world')->territories) - 2, $breakdown['territories']);
        $this->assertArrayHasKey('Europe', $breakdown['regions']);
        $this->assertArrayNotHasKey('North America', $breakdown['regions']);
        $this->assertSame($engine->reinforcementsFor(0), $breakdown['base'] + array_sum($breakdown['regions']));
    }

    public function test_trade_any_uses_a_valid_set(): void
    {
        $engine = Engine::newGame('Tester', 1);
        $engine->state['players'][0]['cards'] = [
            ['territory' => null, 'symbol' => 'cavalry'],
            ['territory' => null, 'symbol' => 'infantry'],
            ['territory' => null, 'symbol' => 'artillery'],
        ];
        $engine->tradeAny();
        $this->assertSame([], $engine->state['players'][0]['cards']);

        $this->expectException(GameRuleException::class);
        $engine->tradeAny();
    }

    public function test_battles_are_recorded_in_stats_and_history(): void
    {
        $engine = $this->duel(attackers: 10, defenders: 1);
        $engine->state['phase'] = 'attack';
        $engine = new Engine($engine->state, $this->scripted([6, 6, 6, 1]));
        $engine->attack('alaska', 'western_canada', 3);

        $this->assertSame(1, $engine->state['stats'][0]['battles']);
        $this->assertSame(1, $engine->state['stats'][0]['conquered']);
        $this->assertSame(1, $engine->state['stats'][0]['destroyed']);
        $this->assertSame(1, $engine->state['stats'][1]['lost']);
        $this->assertNotEmpty($engine->state['history']);
    }

    public function test_history_has_one_point_per_round_and_ends_at_the_finish(): void
    {
        $engine = Engine::newGame('Bot', 2, map: 'frontier');
        $engine->state['players'][0]['ai'] = true;
        for ($i = 0; $i < 60 && ! $engine->isOver(); $i++) {
            $engine->runAi(simulate: true);
        }

        $rounds = array_column($engine->state['history'], 'round');
        $this->assertSame($rounds, array_values(array_unique($rounds)));
        $this->assertSame($engine->state['round'], end($rounds));
        $final = end($engine->state['history'])['territories'];
        $this->assertSame(count($engine->state['owners']), $final[$engine->state['winner']]);
    }

    public function test_ai_stops_when_no_human_is_left(): void
    {
        $engine = Engine::newGame('Tester', 2);
        $engine->state['players'][0]['alive'] = false;
        $engine->state['turn'] = 1;
        $before = $engine->state['round'];

        $engine->runAi();

        $this->assertSame($before, $engine->state['round']);
        $this->assertFalse($engine->humansAlive());
    }

    public function test_autoplay_plays_a_humans_turn_without_taking_their_seat(): void
    {
        $engine = Engine::newGame(['Ann', 'Ben'], 0, map: 'frontier');
        $engine->autoplayTurn();

        $this->assertSame(1, $engine->current());
        $this->assertFalse($engine->state['players'][0]['ai']);
    }

    public function test_every_seat_has_a_distinct_colour_and_shape(): void
    {
        $this->assertCount(5, array_unique(Pieces::COLORS));
        $this->assertCount(5, array_unique(Pieces::SHAPES));
        foreach (range(0, 4) as $seat) {
            $this->assertStringContainsString(Pieces::color($seat), Pieces::svg($seat, 10, 10, 5));
        }
    }

    public function test_blitz_odds_match_known_values(): void
    {
        $this->assertEqualsWithDelta(0.4167, Odds::blitz(1, 1), 0.001);
        // 3 vs 1, rolling until done: .6597 + .3403 × (.5787 + .4213 × .4167)
        $this->assertEqualsWithDelta(0.9164, Odds::blitz(3, 1), 0.001);
        $this->assertSame(1.0, Odds::blitz(5, 0));
        $this->assertSame(0.0, Odds::blitz(0, 5));
        $this->assertGreaterThan(Odds::blitz(8, 4), Odds::blitz(9, 4));
    }

    /** Difficulty must mean what it says: the player wins less as the AI gets harder. */
    public function test_difficulty_levels_are_ordered_for_the_player(): void
    {
        mt_srand(20261209);
        $rng = fn (int $min, int $max): int => mt_rand($min, $max);
        $tournament = new GameTournament;
        $rate = [];
        foreach (Engine::DIFFICULTIES as $level) {
            $wins = 0;
            for ($g = 0; $g < 120; $g++) {
                $engine = $tournament->play(['frontier', 'realms'][$g % 2], $level, 4, $me = $g % 4, $rng);
                $wins += $engine->state['winner'] === $me ? 1 : 0;
            }
            $rate[$level] = $wins / 120;
        }

        $this->assertGreaterThan($rate['normal'], $rate['easy'], json_encode($rate));
        $this->assertGreaterThan($rate['hard'], $rate['normal'], json_encode($rate));
    }

    /** Player 0 holds everything except Western Canada and Pampas, which player 1 holds. */
    public function test_capitals_rule_gives_each_player_their_strongest_territory(): void
    {
        $engine = Engine::newGame('Tester', 2, rules: ['capitals']);

        $this->assertTrue($engine->hasRule('capitals'));
        $this->assertCount(3, $engine->capitals());
        foreach ($engine->capitals() as $seat => $capital) {
            $this->assertSame($seat, $engine->state['owners'][$capital]);
            $strongest = max(array_map(fn ($t) => $engine->state['armies'][$t], $engine->territoriesOf($seat)));
            $this->assertSame($strongest, $engine->state['armies'][$capital]);
        }
        $this->assertSame([], Engine::newGame('Tester', 2)->capitals(), 'off by default');
        $this->assertSame(['fog'], Engine::newGame('Tester', 1, rules: ['fog', 'bogus'])->state['rules'], 'unknown rules are dropped');
    }

    public function test_capitals_are_fortified(): void
    {
        $engine = $this->duel(attackers: 3, defenders: 2);
        $engine->state['rules'] = ['capitals'];
        $engine->state['capitals'] = [0 => 'alaska', 1 => 'western_canada'];
        $engine->state['phase'] = 'attack';
        // Attack 5,1 vs defence 4,1: normally the attacker wins the top pair, but the capital's 4 becomes 5.
        $engine = new Engine($engine->state, $this->scripted([5, 1, 4, 1]));
        $engine->attack('alaska', 'western_canada', 2);

        $this->assertSame([5, 1], $engine->state['last_roll']['defend']);
        $this->assertSame(2, $engine->state['last_roll']['lost_attacker']);
    }

    public function test_holding_every_capital_wins_even_with_enemies_alive(): void
    {
        $engine = $this->duel(attackers: 10, defenders: 1);
        $engine->state['rules'] = ['capitals'];
        $engine->state['capitals'] = [0 => 'alaska', 1 => 'western_canada'];
        $engine->state['phase'] = 'attack';
        $engine = new Engine($engine->state, $this->scripted([6, 6, 6, 1]));
        $engine->attack('alaska', 'western_canada', 3);

        $this->assertSame(0, $engine->state['winner']);
        $this->assertTrue($engine->state['players'][1]['alive'], 'player 1 still holds Pampas');
        $this->assertStringContainsString('every capital', $engine->state['log'][0]['text']);
    }

    public function test_capital_and_fog_games_play_to_completion(): void
    {
        foreach ([['capitals'], ['fog'], ['capitals', 'fog']] as $rules) {
            foreach (['easy', 'hard'] as $level) {
                $engine = Engine::newGame('Bot', 3, difficulty: $level, rules: $rules);
                $engine->state['players'][0]['ai'] = true;
                for ($i = 0; $i < 80 && ! $engine->isOver(); $i++) {
                    $engine->runAi(simulate: true);
                }
                $this->assertTrue($engine->isOver(), implode('+', $rules)." on $level did not finish");
            }
        }
    }

    public function test_fog_shows_only_own_territories_and_neighbours(): void
    {
        $engine = $this->duel(attackers: 3, defenders: 2);
        $this->assertNull($engine->visibleTo(0), 'no fog, everything visible');

        $engine->state['rules'] = ['fog'];
        $visible = $engine->visibleTo(1); // player 1 holds Western Canada and Pampas
        $this->assertArrayHasKey('western_canada', $visible);
        $this->assertArrayHasKey('alaska', $visible);
        $this->assertArrayHasKey('amazonia', $visible);
        $this->assertArrayNotHasKey('china', $visible);

        $engine->state['winner'] = 0;
        $this->assertNull($engine->visibleTo(1), 'the fog lifts when the game ends');
    }

    public function test_neutral_armies_hold_land_but_never_take_a_turn(): void
    {
        $engine = Engine::newGame('Tester', 1, rules: ['neutral', 'capitals']);

        $this->assertCount(3, $engine->state['players']);
        $this->assertTrue($engine->isNeutral(2));
        $neutral = $engine->territoriesOf(2);
        $this->assertNotEmpty($neutral);
        foreach ($neutral as $t) {
            $this->assertSame(2, $engine->state['armies'][$t]);
        }
        $this->assertArrayNotHasKey(2, $engine->capitals(), 'neutrals have no capital');
        $this->assertSame([], array_diff(['capitals', 'fog'], Engine::newGame('T', 2, rules: ['neutral', 'capitals', 'fog'])->state['rules']));
        $this->assertNotContains('neutral', Engine::newGame('T', 2, rules: ['neutral'])->state['rules'], 'only for 2 players');

        // The AI never hands the turn to the neutral seat, and the game still ends.
        $engine->state['players'][0]['ai'] = true;
        for ($i = 0; $i < 80 && ! $engine->isOver(); $i++) {
            $this->assertNotSame(2, $engine->current());
            $engine->runAi(simulate: true);
        }
        $this->assertTrue($engine->isOver());
        $this->assertNotSame(2, $engine->state['winner']);
    }

    public function test_beating_the_only_rival_wins_even_while_neutrals_hold_land(): void
    {
        $engine = $this->duel(attackers: 10, defenders: 1);
        $engine->state['players'][] = ['name' => 'Neutral', 'ai' => true, 'neutral' => true, 'alive' => true, 'cards' => []];
        $engine->state['owners']['pampas'] = 2; // player 1 now holds only Western Canada
        $engine->state['owners']['china'] = 2;
        $engine->state['phase'] = 'attack';
        $engine = new Engine($engine->state, $this->scripted([6, 6, 6, 1]));
        $engine->attack('alaska', 'western_canada', 3);

        $this->assertSame(0, $engine->state['winner']);
    }

    public function test_every_player_gets_a_secret_mission(): void
    {
        foreach (Map::available() as $map) {
            $engine = Engine::newGame('Tester', 3, map: $map, rules: ['missions']);
            $this->assertCount(4, $engine->state['missions'], $map);
            foreach (array_keys($engine->state['players']) as $seat) {
                $this->assertNotEmpty($engine->missionText($seat));
                [$have, $need] = $engine->missionProgress($seat);
                $this->assertLessThan($need, $have, "$map: nobody starts with their mission done");
                if ($engine->mission($seat)['type'] === 'destroy') {
                    $this->assertNotSame($seat, $engine->mission($seat)['target']);
                }
            }
        }
    }

    public function test_completing_a_region_mission_wins(): void
    {
        $engine = $this->duel(attackers: 10, defenders: 1);
        $engine->state['rules'] = ['missions'];
        $engine->state['missions'] = [0 => ['type' => 'regions', 'regions' => ['north_america', 'south_america']], 1 => ['type' => 'territories', 'count' => 30]];
        $engine->state['owners']['pampas'] = 0;
        $engine->state['owners']['china'] = 1; // player 1 stays alive
        $engine->state['phase'] = 'attack';
        $engine = new Engine($engine->state, $this->scripted([6, 6, 6, 1]));
        $engine->attack('alaska', 'western_canada', 3);

        $this->assertSame(0, $engine->state['winner']);
        $this->assertTrue($engine->state['players'][1]['alive']);
        $this->assertStringContainsString('secret mission', $engine->state['log'][0]['text']);
    }

    public function test_destroy_mission_needs_your_own_hand_on_the_kill(): void
    {
        $engine = $this->duel(attackers: 10, defenders: 1);
        $engine->state['rules'] = ['missions'];
        $engine->state['missions'] = [0 => ['type' => 'destroy', 'target' => 1]];
        $this->assertSame([0, 1], $engine->missionProgress(0));
        $this->assertEqualsCanonicalizing(['western_canada', 'pampas'], $engine->missionTargets(0));
        $engine->state['stats'][1]['out_by'] = 0;
        $engine->state['players'][1]['alive'] = false;
        $this->assertTrue((fn () => $this->missionComplete(0))->call($engine));
    }

    public function test_mission_games_play_to_completion(): void
    {
        foreach ([2, 3, 4] as $players) {
            $engine = Engine::newGame('Bot', $players - 1, rules: ['missions']);
            $engine->state['players'][0]['ai'] = true;
            for ($i = 0; $i < 80 && ! $engine->isOver(); $i++) {
                $engine->runAi(simulate: true);
            }
            $this->assertTrue($engine->isOver(), "$players-player mission game did not finish");
        }
    }

    private function duel(int $attackers, int $defenders): Engine
    {
        $engine = Engine::newGame('Tester', 1);
        foreach (Map::get('world')->ids() as $id) {
            $engine->state['owners'][$id] = 0;
            $engine->state['armies'][$id] = 1;
        }
        $engine->state['owners']['western_canada'] = 1;
        $engine->state['owners']['pampas'] = 1; // keeps player 1 alive after losing Western Canada
        $engine->state['armies']['western_canada'] = $defenders;
        $engine->state['armies']['alaska'] = $attackers;

        return $engine;
    }
}
