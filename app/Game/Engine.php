<?php

namespace App\Game;

use Closure;

/**
 * Pure rules engine. Operates on a plain state array so it can be stored as JSON.
 *
 * Turn structure: reinforce → attack (→ occupy after each conquest) → fortify → next player.
 */
class Engine
{
    public const AI_NAMES = ['General Voss', 'Marshal Iyra', 'Warden Kael', 'Baron Ostrik'];

    public const SYMBOLS = ['infantry', 'cavalry', 'artillery'];

    /** Armies granted for the 1st, 2nd, … set traded in; afterwards +5 each. */
    public const TRADE_VALUES = [4, 6, 8, 10, 12, 15];

    /** Starting armies per player, keyed by player count. */
    public const LOG_LIMIT = 80;

    public const DIFFICULTIES = ['easy', 'normal', 'hard'];

    /** @var Closure(int, int): int */
    private Closure $rng;

    public Map $map;

    public function __construct(public array $state, ?Closure $rng = null)
    {
        $this->rng = $rng ?? fn (int $min, int $max): int => random_int($min, $max);
        $this->map = Map::get($state['map'] ?? Map::LEGACY);
    }

    /** Build a fresh game with territories dealt randomly and starting armies spread out. */
    /**
     * @param  string|list<string>  $humans  one name (solo) or the human seats in order
     * @param  int  $opponents  number of AI players
     */
    public const RULES = ['capitals', 'fog', 'neutral', 'missions'];

    public static function newGame(string|array $humans, int $opponents, ?Closure $rng = null, string $difficulty = 'normal', string $map = Map::DEFAULT, array $rules = []): self
    {
        $humans = array_values((array) $humans);
        $count = count($humans) + $opponents;
        if ($humans === [] || $count < 2 || $count > 5) {
            throw new GameRuleException('A campaign needs 2 to 5 players.');
        }
        if ($opponents < 0 || (count($humans) === 1 && $opponents < 1)) {
            throw new GameRuleException('Choose between 1 and 4 opponents.');
        }
        if (! in_array($difficulty, self::DIFFICULTIES, true)) {
            throw new GameRuleException('Unknown difficulty.');
        }

        if (! Map::has($map)) {
            throw new GameRuleException('Unknown map.');
        }

        $engine = new self(['map' => $map], $rng);

        $players = [];
        foreach ($humans as $i => $name) {
            $players[] = ['name' => $name, 'ai' => false, 'alive' => true, 'cards' => []];
        }
        for ($i = 0; $i < $opponents; $i++) {
            $players[] = ['name' => self::AI_NAMES[$i], 'ai' => true, 'alive' => true, 'cards' => []];
        }

        // Neutral armies only make sense head-to-head: a passive third side.
        $rules = array_values(array_intersect(self::RULES, $rules));
        if (in_array('neutral', $rules, true) && $count !== 2) {
            $rules = array_values(array_diff($rules, ['neutral']));
        }
        if (in_array('neutral', $rules, true)) {
            $players[] = ['name' => 'Neutral', 'ai' => true, 'neutral' => true, 'alive' => true, 'cards' => []];
        }

        $ids = $engine->shuffle($engine->map->ids());
        $owners = [];
        $armies = [];
        foreach ($ids as $i => $id) {
            $owners[$id] = $i % count($players);
            $armies[$id] = empty($players[$owners[$id]]['neutral']) ? 1 : 2;
        }

        foreach (array_keys(array_filter($players, fn ($pl) => empty($pl['neutral']))) as $p) {
            $owned = array_keys(array_filter($owners, fn ($o) => $o === $p));
            $extra = $engine->map->armies[$count] - count($owned);
            for ($n = 0; $n < $extra; $n++) {
                $armies[$owned[$engine->roll(0, count($owned) - 1)]]++;
            }
        }

        $deck = [];
        foreach ($engine->map->ids() as $i => $id) {
            $deck[] = ['territory' => $id, 'symbol' => self::SYMBOLS[$i % 3]];
        }
        $deck[] = ['territory' => null, 'symbol' => 'wild'];
        $deck[] = ['territory' => null, 'symbol' => 'wild'];

        $engine->state = [
            'map' => $map,
            'players' => $players,
            'owners' => $owners,
            'armies' => $armies,
            'turn' => 0,
            'round' => 1,
            'phase' => 'reinforce',
            'reserve' => 0,
            'deck' => $engine->shuffle($deck),
            'discard' => [],
            'trades' => 0,
            'conquered' => false,
            'pending' => null,
            'last_roll' => null,
            'winner' => null,
            'log' => [],
            'seq' => 0,
            'marks' => [],
            'stats' => array_fill(0, count($players), ['battles' => 0, 'conquered' => 0, 'destroyed' => 0, 'lost' => 0]),
            'history' => [],
            'difficulty' => $difficulty,
            'rules' => $rules,
            'capitals' => [],
        ];

        if ($engine->hasRule('missions')) {
            $engine->dealMissions();
        }

        if ($engine->hasRule('capitals')) {
            // Each player's strongest starting territory becomes their capital.
            foreach (array_keys(array_filter($players, fn ($pl) => empty($pl['neutral']))) as $p) {
                $owned = $engine->territoriesOf($p);
                usort($owned, fn ($x, $y) => $armies[$y] <=> $armies[$x]);
                $engine->state['capitals'][$p] = $owned[0];
            }
        }

        $engine->snapshot();
        $engine->log('The campaign begins.');
        $engine->startTurn();

        return $engine;
    }

    // ---------------------------------------------------------------- queries

    public function hasRule(string $rule): bool
    {
        return in_array($rule, $this->state['rules'] ?? [], true);
    }

    /** @return array<int, string> seat => capital territory (empty unless the capitals rule is on) */
    public function capitals(): array
    {
        return $this->state['capitals'] ?? [];
    }

    /** A neutral seat holds territory but never takes a turn. */
    public function isNeutral(int $seat): bool
    {
        return ! empty($this->state['players'][$seat]['neutral']);
    }

    /** @return array{type: string, regions?: list<string>, count?: int, target?: int}|null */
    public function mission(int $seat): ?array
    {
        return $this->state['missions'][$seat] ?? null;
    }

    public function missionText(int $seat): ?string
    {
        $m = $this->mission($seat);

        return match ($m['type'] ?? null) {
            'regions' => 'Hold all of '.implode(' and ', array_map(fn ($r) => $this->map->regions[$r]['name'], $m['regions'])).'.',
            'territories' => "Hold {$m['count']} territories.",
            'destroy' => "Eliminate {$this->name($m['target'])}. If someone else gets there first, hold ".$this->missionFallback().' territories instead.',
            default => null,
        };
    }

    /** Mission progress as [have, need] for the progress bar. */
    public function missionProgress(int $seat): ?array
    {
        $m = $this->mission($seat);
        if ($m === null) {
            return null;
        }
        $mine = $this->territoriesOf($seat);

        return match ($m['type']) {
            'regions' => [count(array_intersect($mine, $this->missionTerritories($m))), count($this->missionTerritories($m))],
            'territories' => [min(count($mine), $m['count']), $m['count']],
            'destroy' => $this->state['players'][$m['target']]['alive']
                ? [count($this->territoriesOf($m['target'])) === 0 ? 1 : 0, 1]
                : [min(count($mine), $this->missionFallback()), $this->missionFallback()],
        };
    }

    /** Territories the mission points at, for highlighting on the board. */
    public function missionTargets(int $seat): array
    {
        $m = $this->mission($seat);

        return match ($m['type'] ?? null) {
            'regions' => $this->missionTerritories($m),
            'destroy' => $this->state['players'][$m['target']]['alive'] ? $this->territoriesOf($m['target']) : [],
            default => [],
        };
    }

    private function missionTerritories(array $m): array
    {
        return array_merge(...array_map(fn ($r) => $this->map->regionTerritories($r), $m['regions']));
    }

    private function missionFallback(): int
    {
        return (int) ceil(count($this->state['owners']) * 0.6);
    }

    private function missionComplete(int $seat): bool
    {
        $m = $this->mission($seat);
        if ($m === null) {
            return false;
        }
        $mine = $this->territoriesOf($seat);

        return match ($m['type']) {
            'regions' => array_diff($this->missionTerritories($m), $mine) === [],
            'territories' => count($mine) >= $m['count'],
            'destroy' => ($this->state['stats'][$m['target']]['out_by'] ?? null) === $seat
                || (! $this->state['players'][$m['target']]['alive'] && count($mine) >= $this->missionFallback()),
        };
    }

    /**
     * One hidden goal per real player: two regions totalling 35–55% of the
     * map, 60% of all territories, or (3+ players) eliminating a rival.
     */
    private function dealMissions(): void
    {
        $regions = array_keys($this->map->regions);
        $total = count($this->state['owners']);
        $pairs = [];
        foreach ($regions as $i => $a) {
            foreach (array_slice($regions, $i + 1) as $b) {
                $size = count($this->map->regionTerritories($a)) + count($this->map->regionTerritories($b));
                if ($size >= $total * 0.35 && $size <= $total * 0.55) {
                    $pairs[] = [$a, $b];
                }
            }
        }

        $seats = array_keys(array_filter($this->state['players'], fn ($pl) => empty($pl['neutral'])));
        $pool = [['type' => 'territories', 'count' => $this->missionFallback()]];
        foreach ($this->shuffle($pairs) as $pair) {
            $pool[] = ['type' => 'regions', 'regions' => $pair];
        }

        foreach ($this->shuffle($seats) as $n => $seat) {
            $rivals = array_values(array_diff($seats, [$seat]));
            $options = $pool;
            if (count($seats) >= 3) {
                $options[] = ['type' => 'destroy', 'target' => $rivals[$this->roll(0, count($rivals) - 1)]];
            }
            $mission = $options[$this->roll(0, count($options) - 1)];
            if ($mission['type'] === 'regions') {
                $pool = array_values(array_filter($pool, fn ($m) => $m !== $mission)) ?: $pool; // no two players share a pair
            }
            $this->state['missions'][$seat] = $mission;
        }
        ksort($this->state['missions']);
    }

    public function isCapital(string $territory): bool
    {
        return in_array($territory, $this->capitals(), true);
    }

    /**
     * Territories whose army counts this seat may see: everything without fog
     * (or once the game is over); otherwise its own land and its neighbours.
     *
     * @return array<string, true>|null null when everything is visible
     */
    public function visibleTo(?int $seat): ?array
    {
        if (! $this->hasRule('fog') || $this->isOver() || $seat === null || ! $this->state['players'][$seat]['alive']) {
            return null;
        }

        $visible = [];
        foreach ($this->territoriesOf($seat) as $t) {
            $visible[$t] = true;
            foreach ($this->map->neighbors($t) as $n) {
                $visible[$n] = true;
            }
        }

        return $visible;
    }

    public function current(): int
    {
        return $this->state['turn'];
    }

    public function isOver(): bool
    {
        return $this->state['winner'] !== null;
    }

    /** The AI plays the current human's turn once (they ran out of time). */
    public function autoplayTurn(): void
    {
        $p = $this->current();
        if ($this->isOver() || $this->state['players'][$p]['ai']) {
            throw new GameRuleException('There is no human turn to play.');
        }
        $this->log("{$this->name($p)} ran out of time; the AI moved for them.");
        $this->state['players'][$p]['ai'] = true;
        try {
            (new Ai($this))->takeTurn();
        } finally {
            $this->state['players'][$p]['ai'] = false;
        }
    }

    /** Hand a seat to the AI (e.g. a player who left). */
    public function makeAi(int $seat): void
    {
        if (! isset($this->state['players'][$seat])) {
            throw new GameRuleException('No such player.');
        }
        $this->state['players'][$seat]['ai'] = true;
        $this->log("{$this->name($seat)} is now commanded by the AI.");
    }

    /** Whether any human is still in the game (otherwise there is no one to play for). */
    public function humansAlive(): bool
    {
        foreach ($this->state['players'] as $pl) {
            if ($pl['alive'] && ! $pl['ai']) {
                return true;
            }
        }

        return false;
    }

    public function isHumanTurn(): bool
    {
        return ! $this->isOver() && ! $this->state['players'][$this->current()]['ai'];
    }

    /** @return list<string> */
    public function territoriesOf(int $player): array
    {
        return array_keys(array_filter($this->state['owners'], fn ($o) => $o === $player));
    }

    public function reinforcementsFor(int $player): int
    {
        $breakdown = $this->reinforcementBreakdown($player);

        return $breakdown['base'] + array_sum($breakdown['regions']);
    }

    /** @return array{territories: int, base: int, regions: array<string, int>} */
    public function reinforcementBreakdown(int $player): array
    {
        $owned = $this->territoriesOf($player);
        $regions = [];

        foreach ($this->map->regions as $key => $region) {
            if (array_diff($this->map->regionTerritories($key), $owned) === []) {
                $regions[$region['name']] = $region['bonus'];
            }
        }

        return ['territories' => count($owned), 'base' => max(3, intdiv(count($owned), 3)), 'regions' => $regions];
    }

    public function tradeValue(): int
    {
        $n = $this->state['trades'];

        $last = count(self::TRADE_VALUES) - 1;

        return self::TRADE_VALUES[$n] ?? self::TRADE_VALUES[$last] + 5 * ($n - $last);
    }

    /** @param list<int> $indexes */
    public function isValidSet(int $player, array $indexes): bool
    {
        $indexes = array_values(array_unique($indexes));
        $hand = $this->state['players'][$player]['cards'];

        if (count($indexes) !== 3) {
            return false;
        }

        $symbols = [];
        foreach ($indexes as $i) {
            if (! isset($hand[$i])) {
                return false;
            }
            $symbols[] = $hand[$i]['symbol'];
        }

        $wilds = count(array_filter($symbols, fn ($s) => $s === 'wild'));
        $distinct = count(array_unique(array_filter($symbols, fn ($s) => $s !== 'wild')));

        // Any set with a wild is valid; otherwise three of a kind or one of each.
        return $wilds > 0 || $distinct === 1 || $distinct === 3;
    }

    /** @return list<int>|null */
    public function findSet(int $player): ?array
    {
        $count = count($this->state['players'][$player]['cards']);
        for ($a = 0; $a < $count; $a++) {
            for ($b = $a + 1; $b < $count; $b++) {
                for ($c = $b + 1; $c < $count; $c++) {
                    if ($this->isValidSet($player, [$a, $b, $c])) {
                        return [$a, $b, $c];
                    }
                }
            }
        }

        return null;
    }

    /** Owned territories reachable from $from through a chain of owned territories. */
    public function connected(string $from): array
    {
        $owner = $this->state['owners'][$from];
        $seen = [$from => true];
        $queue = [$from];
        while ($queue) {
            foreach ($this->map->neighbors(array_shift($queue)) as $n) {
                if (! isset($seen[$n]) && $this->state['owners'][$n] === $owner) {
                    $seen[$n] = true;
                    $queue[] = $n;
                }
            }
        }
        unset($seen[$from]);

        return array_keys($seen);
    }

    public function difficulty(): string
    {
        return $this->state['difficulty'] ?? 'normal';
    }

    /** Log entries written since the human last ended a turn (oldest first). */
    public function sinceLastTurn(int $seat = 0): array
    {
        $mark = $this->state['marks'][$seat] ?? ($seat === 0 ? ($this->state['mark'] ?? null) : null) ?? PHP_INT_MAX;

        return array_reverse(array_values(array_filter($this->state['log'], fn ($e) => ($e['seq'] ?? 0) > $mark)));
    }

    /** Owner of each region, or null when it is split. */
    public function regionOwners(): array
    {
        $owners = [];
        foreach (array_keys($this->map->regions) as $key) {
            $holders = array_unique(array_map(fn ($t) => $this->state['owners'][$t], $this->map->regionTerritories($key)));
            $owners[$key] = count($holders) === 1 ? reset($holders) : null;
        }

        return $owners;
    }

    // ---------------------------------------------------------------- actions

    public function trade(array $indexes): void
    {
        $this->assertPhase('reinforce');
        $p = $this->current();
        $indexes = array_map('intval', $indexes);

        if (! $this->isValidSet($p, $indexes)) {
            throw new GameRuleException('Those cards are not a valid set.');
        }

        $value = $this->tradeValue();
        $this->state['trades']++;
        $hand = $this->state['players'][$p]['cards'];
        $bonusGiven = false;

        foreach ($indexes as $i) {
            $card = $hand[$i];
            // +2 bonus on one traded card's territory if the player owns it.
            if (! $bonusGiven && $card['territory'] && $this->state['owners'][$card['territory']] === $p) {
                $this->state['armies'][$card['territory']] += 2;
                $bonusGiven = true;
            }
            $this->state['discard'][] = $card;
            unset($hand[$i]);
        }

        $this->state['players'][$p]['cards'] = array_values($hand);
        $this->state['reserve'] += $value;
        $this->log("{$this->name($p)} traded cards for {$value} armies.");
    }

    /** Trade the first valid set in the current player's hand. */
    public function tradeAny(): void
    {
        $set = $this->findSet($this->current());
        if ($set === null) {
            throw new GameRuleException('You have no tradable set.');
        }
        $this->trade($set);
    }

    /**
     * Place several stacks at once, all-or-nothing.
     *
     * @param  array<string, int>  $placements  territory => armies
     */
    public function placeMany(array $placements): void
    {
        $this->assertPhase('reinforce');
        $placements = array_filter(array_map('intval', $placements), fn ($n) => $n !== 0);
        $total = array_sum($placements);

        if ($placements === [] || min($placements) < 1) {
            throw new GameRuleException('Choose where to place your armies.');
        }
        if ($total > $this->state['reserve']) {
            throw new GameRuleException("You only have {$this->state['reserve']} armies to place.");
        }
        foreach (array_keys($placements) as $territory) {
            $this->assertOwned((string) $territory, $this->current());
        }

        foreach ($placements as $territory => $count) {
            $this->place((string) $territory, $count);
        }
    }

    public function place(string $territory, int $count): void
    {
        $this->assertPhase('reinforce');
        $p = $this->current();
        $this->assertOwned($territory, $p);

        if (count($this->state['players'][$p]['cards']) >= 5) {
            throw new GameRuleException('You hold 5 or more cards and must trade a set first.');
        }
        if ($count < 1 || $count > $this->state['reserve']) {
            throw new GameRuleException("You can place between 1 and {$this->state['reserve']} armies.");
        }

        $this->state['armies'][$territory] += $count;
        $this->state['reserve'] -= $count;
        $this->log("{$this->name($p)} placed {$count} on ".$this->map->name($territory).'.');

        if ($this->state['reserve'] === 0) {
            $this->state['phase'] = 'attack';
        }
    }

    /**
     * Resolve one battle. With $blitz the attack repeats until it conquers or the
     * attacker is down to one army.
     */
    public function attack(string $from, string $to, int $dice = 3, bool $blitz = false): void
    {
        $this->assertPhase('attack');
        $p = $this->current();
        $this->assertOwned($from, $p);

        if (! $this->map->exists($to) || $this->state['owners'][$to] === $p) {
            throw new GameRuleException('Choose an enemy territory to attack.');
        }
        if (! $this->map->adjacent($from, $to)) {
            throw new GameRuleException('You can only attack an adjacent territory.');
        }
        if ($this->state['armies'][$from] < 2) {
            throw new GameRuleException('You need at least 2 armies to attack.');
        }

        do {
            $this->battle($from, $to, $dice);
        } while ($blitz && $this->state['phase'] === 'attack' && $this->state['owners'][$to] !== $p && $this->state['armies'][$from] >= 2);
    }

    public function occupy(int $count): void
    {
        $this->assertPhase('occupy');
        ['from' => $from, 'to' => $to, 'min' => $min] = $this->state['pending'];
        $max = $this->state['armies'][$from] - 1;

        if ($count < $min || $count > $max) {
            throw new GameRuleException("Move between {$min} and {$max} armies.");
        }

        $this->state['armies'][$from] -= $count;
        $this->state['armies'][$to] += $count;
        $this->state['pending'] = null;
        $this->state['phase'] = 'attack';
    }

    public function endAttack(): void
    {
        $this->assertPhase('attack');
        $this->state['phase'] = 'fortify';
    }

    public function fortify(string $from, string $to, int $count): void
    {
        $this->assertPhase('fortify');
        $p = $this->current();
        $this->assertOwned($from, $p);
        $this->assertOwned($to, $p);

        if (! in_array($to, $this->connected($from), true)) {
            throw new GameRuleException('Territories must be connected through your own lands.');
        }
        if ($count < 1 || $count >= $this->state['armies'][$from]) {
            throw new GameRuleException('At least one army must stay behind.');
        }

        $this->state['armies'][$from] -= $count;
        $this->state['armies'][$to] += $count;
        $this->log("{$this->name($p)} fortified ".$this->map->name($to)." with {$count}.");
        $this->endTurn();
    }

    public function endTurn(): void
    {
        if (! in_array($this->state['phase'], ['attack', 'fortify'], true)) {
            throw new GameRuleException('Finish placing your reinforcements first.');
        }

        $p = $this->current();
        if (! $this->state['players'][$p]['ai']) {
            // Everything logged after this point is news to the human next turn.
            $this->state['marks'][$p] = $this->state['seq'] ?? 0;
        }
        if ($this->state['conquered']) {
            $this->drawCard($p);
        }

        $count = count($this->state['players']);
        do {
            $p = ($p + 1) % $count;
            if ($p === 0) {
                $this->state['round']++;
                $this->snapshot();
            }
        } while (! $this->state['players'][$p]['alive'] || $this->isNeutral($p));

        $this->state['turn'] = $p;
        $this->startTurn();
    }

    /**
     * Let AI players act until it is a human's turn or the game ends. Stops
     * once no human is left, unless $simulate (all-AI games, e.g. tests).
     */
    public function runAi(bool $simulate = false): void
    {
        $guard = 0;
        while (! $this->isOver() && ($simulate || $this->humansAlive()) && $this->state['players'][$this->current()]['ai'] && $guard++ < 500) {
            (new Ai($this))->takeTurn();
        }
    }

    // ---------------------------------------------------------------- internals

    private function startTurn(): void
    {
        $p = $this->current();
        $this->state['phase'] = 'reinforce';
        $this->state['conquered'] = false;
        $this->state['pending'] = null;
        $this->state['reserve'] = $this->reinforcementsFor($p);
        $this->state['turn_started_at'] = time();
        $this->log("{$this->name($p)} receives {$this->state['reserve']} reinforcements.");
    }

    private function battle(string $from, string $to, int $dice): void
    {
        $p = $this->current();
        $defender = $this->state['owners'][$to];
        $attackDice = max(1, min(3, $dice, $this->state['armies'][$from] - 1));
        $defendDice = min(2, $this->state['armies'][$to]);

        $a = $this->rollDice($attackDice);
        $d = $this->rollDice($defendDice);
        if ($this->isCapital($to)) {
            $d[0] = min(6, $d[0] + 1); // capitals are fortified
        }
        $lostA = $lostD = 0;
        for ($i = 0; $i < min(count($a), count($d)); $i++) {
            $a[$i] > $d[$i] ? $lostD++ : $lostA++;
        }

        $this->state['armies'][$from] -= $lostA;
        $this->state['armies'][$to] -= $lostD;
        $this->stat($p, 'battles');
        $this->stat($p, 'destroyed', $lostD);
        $this->stat($p, 'lost', $lostA);
        $this->stat($defender, 'destroyed', $lostA);
        $this->stat($defender, 'lost', $lostD);
        $this->state['last_roll'] = ['from' => $from, 'to' => $to, 'attack' => $a, 'defend' => $d, 'lost_attacker' => $lostA, 'lost_defender' => $lostD];

        if ($this->state['armies'][$to] > 0) {
            return;
        }

        $this->state['owners'][$to] = $p;
        $this->state['conquered'] = true;
        $this->stat($p, 'conquered');
        $this->log("{$this->name($p)} conquered ".$this->map->name($to)." from {$this->name($defender)}.");
        if ($this->isCapital($to)) {
            $this->log("{$this->name($p)} seized the capital ".$this->map->name($to).'!');
            if (array_diff($this->capitals(), $this->territoriesOf($p)) === []) {
                $this->declareWinner($p, "{$this->name($p)} holds every capital and rules the world!");
            }
        }

        if ($this->territoriesOf($defender) === []) {
            $this->eliminate($defender, $p);
        }
        if (! $this->isOver() && $this->missionComplete($p)) {
            $this->declareWinner($p, "{$this->name($p)} completed their secret mission: ".$this->missionText($p));
        }
        if ($this->isOver()) {
            $this->state['armies'][$to] = $this->state['armies'][$from] - 1;
            $this->state['armies'][$from] = 1;

            return;
        }

        $min = $attackDice;
        $max = $this->state['armies'][$from] - 1;
        if ($min >= $max) {
            // No choice to make: move everything allowed.
            $this->state['armies'][$from] -= $max;
            $this->state['armies'][$to] = $max;
        } else {
            $this->state['phase'] = 'occupy';
            $this->state['pending'] = ['from' => $from, 'to' => $to, 'min' => $min];
        }

        // A fresh card haul can push the hand to 5+: trade immediately, then keep fighting.
        if (count($this->state['players'][$p]['cards']) >= 6 && $this->state['phase'] === 'attack') {
            $this->forcedTradeMidTurn($p);
        }
    }

    private function eliminate(int $loser, int $victor): void
    {
        $this->state['players'][$loser]['alive'] = false;
        $this->state['stats'][$loser]['out_round'] = $this->state['round'];
        $this->state['stats'][$loser]['out_by'] = $victor;
        $this->log("{$this->name($loser)} has been eliminated by {$this->name($victor)}.");
        array_push($this->state['players'][$victor]['cards'], ...$this->state['players'][$loser]['cards']);
        $this->state['players'][$loser]['cards'] = [];

        $alive = array_keys(array_filter($this->state['players'], fn ($pl) => $pl['alive'] && empty($pl['neutral'])));
        if (count($alive) === 1 && ! $this->isOver()) {
            $this->declareWinner($victor, "{$this->name($victor)} rules the world!");
        }
    }

    private function declareWinner(int $victor, string $message): void
    {
        $this->state['winner'] = $victor;
        $this->state['phase'] = 'over';
        $this->snapshot();
        $this->log($message);
    }

    private function forcedTradeMidTurn(int $p): void
    {
        while (count($this->state['players'][$p]['cards']) >= 5 && ($set = $this->findSet($p))) {
            $this->state['phase'] = 'reinforce';
            $this->trade($set);
            // Place mid-turn armies on the strongest frontline territory.
            $owned = $this->territoriesOf($p);
            usort($owned, fn ($x, $y) => $this->state['armies'][$y] <=> $this->state['armies'][$x]);
            $this->state['armies'][$owned[0]] += $this->state['reserve'];
            $this->state['reserve'] = 0;
            $this->state['phase'] = 'attack';
        }
    }

    private function stat(int $player, string $key, int $by = 1): void
    {
        $this->state['stats'][$player][$key] = ($this->state['stats'][$player][$key] ?? 0) + $by;
    }

    /** Record territories held per player, for the end-of-campaign chart. */
    private function snapshot(): void
    {
        $counts = array_fill(0, count($this->state['players']), 0);
        foreach ($this->state['owners'] as $owner) {
            $counts[$owner]++;
        }
        $history = $this->state['history'] ?? [];
        // Ownership as one digit per territory in map order, for replays.
        $owners = implode('', array_map(fn ($id) => $this->state['owners'][$id], $this->map->ids()));
        $entry = ['round' => $this->state['round'], 'territories' => $counts, 'owners' => $owners];
        // One point per round; the final snapshot replaces a same-round one.
        if ($history !== [] && end($history)['round'] === $entry['round']) {
            array_pop($history);
        }
        $history[] = $entry;
        $this->state['history'] = $history;
    }

    private function drawCard(int $p): void
    {
        if ($this->state['deck'] === []) {
            $this->state['deck'] = $this->shuffle($this->state['discard']);
            $this->state['discard'] = [];
        }
        if ($card = array_shift($this->state['deck'])) {
            $this->state['players'][$p]['cards'][] = $card;
        }
    }

    /** @return list<int> sorted high to low */
    private function rollDice(int $n): array
    {
        $dice = [];
        for ($i = 0; $i < $n; $i++) {
            $dice[] = $this->roll(1, 6);
        }
        rsort($dice);

        return $dice;
    }

    private function roll(int $min, int $max): int
    {
        return ($this->rng)($min, $max);
    }

    private function shuffle(array $items): array
    {
        $items = array_values($items);
        for ($i = count($items) - 1; $i > 0; $i--) {
            $j = $this->roll(0, $i);
            [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
        }

        return $items;
    }

    private function assertPhase(string $phase): void
    {
        if ($this->isOver()) {
            throw new GameRuleException('This campaign is over.');
        }
        if ($this->state['phase'] !== $phase) {
            throw new GameRuleException("That move is not allowed during the {$this->state['phase']} phase.");
        }
    }

    private function assertOwned(string $territory, int $player): void
    {
        if (! $this->map->exists($territory) || $this->state['owners'][$territory] !== $player) {
            throw new GameRuleException('You do not control that territory.');
        }
    }

    public function name(int $player): string
    {
        return $this->state['players'][$player]['name'];
    }

    private function log(string $message): void
    {
        $this->state['seq'] = ($this->state['seq'] ?? 0) + 1;
        array_unshift($this->state['log'], ['seq' => $this->state['seq'], 'round' => $this->state['round'] ?? 1, 'text' => $message]);
        $this->state['log'] = array_slice($this->state['log'], 0, self::LOG_LIMIT);
    }
}
