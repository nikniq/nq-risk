@extends('layouts.app')

@section('title', 'How to play · '.config('app.name'))

@push('head')
<style>
    .guide { max-width: 760px; }
    .guide h2 { margin-top: 34px; }
    .guide ol, .guide ul { color: #b7b9ac; line-height: 1.75; padding-left: 22px; }
    .guide b { color: #e8dfbf; }
    .guide .sheet p:last-child { margin-bottom: 0; }
    .guide table { width: 100%; border-collapse: collapse; font-size: 14px; color: #d6d7ce; }
    .guide td, .guide th { padding: 6px 8px; border-bottom: 1px solid #ffffff14; text-align: left; }
</style>
@endpush

@section('content')
<article class="guide">
    <div class="eyebrow">Field manual</div>
    <h1 style="font-size:clamp(34px,6vw,56px)">How to play</h1>
    <p>Conquer every territory on the map — or meet your campaign's special goal. Each turn has three steps: <b>reinforce</b>, <b>attack</b>, <b>fortify</b>.</p>

    <h2>1 · Reinforce</h2>
    <p>At the start of your turn you get armies to place:</p>
    <ul>
        <li><b>Territories ÷ 3</b>, rounded down, minimum 3.</li>
        <li><b>Region bonus</b> for every region you hold completely. The bonus is printed on the map, e.g. "Asia +7".</li>
        <li><b>Card sets</b> you trade in (see below).</li>
    </ul>
    <p>Click your territories to queue armies one at a time. Shift+click places everything that's left, and Alt+click takes one back. Then confirm.</p>

    <h2>2 · Attack</h2>
    <p>Click one of your territories with 2+ armies, then a highlighted enemy neighbour. Dashed lines are sea routes, which count as borders.</p>
    <ul>
        <li>You roll up to <b>3 dice</b> (one fewer than your armies), and the defender rolls up to <b>2</b>.</li>
        <li>Highest dice are compared in pairs. <b>Ties go to the defender.</b> Each lost pair costs that side one army.</li>
        <li><b>Blitz</b> keeps rolling until you win or run out. The panel shows your exact odds of taking the territory first.</li>
        <li>Win, and you move armies in (at least as many as dice you rolled).</li>
    </ul>
    <p>Conquer at least one territory in a turn to earn a <b>card</b>.</p>

    <h2>3 · Fortify</h2>
    <p>Once per turn, move armies from one territory to another you can reach through your own land. Then your turn ends. You can also end your turn without fortifying.</p>

    <h2>Cards</h2>
    <div class="sheet">
        <p>Trade a set of three for armies: <b>three alike</b>, <b>one of each</b> (infantry, cavalry, artillery), or <b>any two plus a ★ wild</b>. Sets are worth 4, 6, 8, 10, 12, 15 and then +5 each, growing every time anyone trades. If a traded card shows a territory you hold, it gets <b>+2</b> armies. With 5 or more cards you must trade.</p>
    </div>

    <h2>Rule variants</h2>
    <table>
        <tr><th>Variant</th><th>What changes</th></tr>
        <tr><td><b>★ Capitals</b></td><td>Hold every capital at once to win. Capitals defend at +1 on the best die.</td></tr>
        <tr><td><b>🗝 Secret missions</b></td><td>Everyone has a hidden goal. Complete yours to win instantly.</td></tr>
        <tr><td><b>Fog of war</b></td><td>You only see enemy armies that border your land.</td></tr>
        <tr><td><b>Neutral armies</b></td><td>2-player only: grey territories that never move but block the way.</td></tr>
    </table>

    <h2>Keyboard</h2>
    <table>
        <tr><td><kbd>A</kbd> / <kbd>B</kbd></td><td>Attack once / Blitz</td></tr>
        <tr><td><kbd>F</kbd></td><td>Stop attacking and fortify</td></tr>
        <tr><td><kbd>E</kbd></td><td>End turn</td></tr>
        <tr><td><kbd>Enter</kbd> / <kbd>R</kbd></td><td>Confirm / reset placements</td></tr>
        <tr><td><kbd>Esc</kbd></td><td>Clear selection</td></tr>
    </table>

    <h2>Tips</h2>
    <ul>
        <li>Small regions with few borders (often +2) are easier to hold than big ones.</li>
        <li>Attack with big stacks. 3 dice against 1 wins about two times in three.</li>
        <li>Grab a card every turn when you can. Late-game sets are worth a lot.</li>
        <li>Fortify toward the front line. Armies in the interior do nothing.</li>
    </ul>

    <p style="margin-top:30px"><a class="button primary" href="{{ route('game') }}">Start a campaign</a></p>
</article>
@endsection
