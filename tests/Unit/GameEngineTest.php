<?php

namespace Tests\Unit;

use App\Game\Engine;
use App\Game\GameRuleException;
use App\Game\Map;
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

    public function test_map_borders_are_symmetric_and_connected(): void
    {
        foreach (Map::adjacency() as $id => $neighbors) {
            $this->assertNotEmpty($neighbors, "$id has no neighbours");
            foreach ($neighbors as $n) {
                $this->assertTrue(Map::adjacent($n, $id));
            }
        }

        $seen = ['frostholm' => true];
        $queue = ['frostholm'];
        while ($queue) {
            foreach (Map::neighbors(array_shift($queue)) as $n) {
                if (! isset($seen[$n])) {
                    $seen[$n] = true;
                    $queue[] = $n;
                }
            }
        }
        $this->assertCount(count(Map::TERRITORIES), $seen);
    }

    public function test_new_game_deals_every_territory_with_correct_army_totals(): void
    {
        $engine = Engine::newGame('Tester', 2);
        $state = $engine->state;

        $this->assertCount(24, $state['owners']);
        $this->assertSame('reinforce', $state['phase']);
        $this->assertSame(0, $state['turn']);
        foreach ([0, 1, 2] as $p) {
            $total = array_sum(array_map(fn ($t) => $state['armies'][$t], $engine->territoriesOf($p)));
            $this->assertSame(Engine::STARTING_ARMIES[3], $total);
        }
        $this->assertCount(26, $state['deck']);
    }

    public function test_reinforcements_include_region_bonus(): void
    {
        $engine = Engine::newGame('Tester', 1);
        foreach (Map::ids() as $id) {
            $engine->state['owners'][$id] = 1;
        }
        foreach (Map::regionTerritories('oriens') as $id) {
            $engine->state['owners'][$id] = 0;
        }

        // 4 territories → minimum 3, plus Oriens bonus 2.
        $this->assertSame(5, $engine->reinforcementsFor(0));
    }

    public function test_attack_compares_highest_dice_and_defender_wins_ties(): void
    {
        $engine = $this->duel(attackers: 4, defenders: 2);
        $engine->state['phase'] = 'attack';
        // Fresh RNG: attack rolls 6,3,1 → [6,3,1]; defence rolls 3,2 → [3,2]. 6>3, 3>2 → defender loses 2.
        $engine = new Engine($engine->state, $this->scripted([6, 3, 1, 3, 2]));
        $engine->attack('frostholm', 'ironfjord', 3);

        $this->assertSame(0, $engine->state['owners']['ironfjord']);
        $this->assertSame('attack', $engine->state['phase'], 'moving the minimum (3) leaves nothing to choose');
        $this->assertSame(1, $engine->state['armies']['frostholm']);
        $this->assertSame(3, $engine->state['armies']['ironfjord']);

        $tie = $this->duel(attackers: 3, defenders: 2);
        $tie->state['phase'] = 'attack';
        $tie = new Engine($tie->state, $this->scripted([4, 4, 4, 4]));
        $tie->attack('frostholm', 'ironfjord', 3);
        $this->assertSame(1, $tie->state['armies']['frostholm']);
        $this->assertSame(2, $tie->state['armies']['ironfjord']);
    }

    public function test_conquest_with_spare_armies_enters_occupy_phase(): void
    {
        $engine = $this->duel(attackers: 10, defenders: 1);
        $engine->state['phase'] = 'attack';
        $engine = new Engine($engine->state, $this->scripted([6, 6, 6, 1]));
        $engine->attack('frostholm', 'ironfjord', 3);

        $this->assertSame('occupy', $engine->state['phase']);
        $this->expectException(GameRuleException::class);
        $engine->occupy(2); // below the 3 dice rolled
    }

    public function test_cannot_attack_non_adjacent_or_own_territory(): void
    {
        $engine = $this->duel(attackers: 5, defenders: 1);
        $engine->state['phase'] = 'attack';

        $this->expectException(GameRuleException::class);
        $engine->attack('frostholm', 'southwatch');
    }

    public function test_card_sets(): void
    {
        $engine = Engine::newGame('Tester', 1);
        $engine->state['players'][0]['cards'] = [
            ['territory' => 'frostholm', 'symbol' => 'infantry'],
            ['territory' => 'ironfjord', 'symbol' => 'infantry'],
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
        // Southwatch is player 0's but cut off by player 1's Austral holdings.
        $engine->state['owners']['cinderreach'] = 1;
        $engine->state['owners']['coralbay'] = 1;

        $this->expectException(GameRuleException::class);
        $engine->fortify('frostholm', 'southwatch', 1);
    }

    public function test_ai_games_always_finish(): void
    {
        foreach ([1, 2, 4] as $opponents) {
            $engine = Engine::newGame('Bot', $opponents);
            $engine->state['players'][0]['ai'] = true;
            $engine->runAi();
            for ($i = 0; $i < 50 && ! $engine->isOver(); $i++) {
                $engine->runAi();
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
                $engine->runAi();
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
        $this->assertSame(0, $owners['verdan']);
        $this->assertNull($owners['borealis']);
        $this->assertNull($owners['austral']);
    }

    /** Player 0 holds everything except Ironfjord and Dunesea, which player 1 holds. */
    private function duel(int $attackers, int $defenders): Engine
    {
        $engine = Engine::newGame('Tester', 1);
        foreach (Map::ids() as $id) {
            $engine->state['owners'][$id] = 0;
            $engine->state['armies'][$id] = 1;
        }
        $engine->state['owners']['ironfjord'] = 1;
        $engine->state['owners']['dunesea'] = 1; // keeps player 1 alive after losing Ironfjord
        $engine->state['armies']['ironfjord'] = $defenders;
        $engine->state['armies']['frostholm'] = $attackers;

        return $engine;
    }
}
