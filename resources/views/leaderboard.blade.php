@extends('layouts.app')

@section('title', 'Leaderboard · '.config('app.name'))

@section('content')
<div class="eyebrow">Hall of commanders</div>
<h1 style="font-size:clamp(34px,6vw,56px)">Leaderboard</h1>
<p class="small">Victories across solo and multiplayer campaigns by signed-in commanders. Updated every 10 minutes.</p>

<section class="sheet" style="max-width:760px">
    @if ($rows === [])
        <p class="small" style="margin:0">No finished campaigns yet. <a href="{{ route('game') }}">Win one</a> to claim the top spot.</p>
    @else
        <div class="table-wrap"><table class="table">
            <thead><tr><th>#</th><th>Commander</th><th style="text-align:right">Victories</th><th style="text-align:right">Defeats</th><th style="text-align:right">Win rate</th></tr></thead>
            <tbody>
            @foreach ($rows as $i => $row)
                <tr @if (auth()->id() === $row['id']) style="background:#d3b86e14" @endif>
                    <td>{{ ['🥇', '🥈', '🥉'][$i] ?? $i + 1 }}</td>
                    <td>{{ $row['name'] }}{{ auth()->id() === $row['id'] ? ' (you)' : '' }}</td>
                    <td style="text-align:right"><b>{{ $row['won'] }}</b></td>
                    <td style="text-align:right">{{ $row['lost'] }}</td>
                    <td style="text-align:right">{{ round($row['rate'] * 100) }}%</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
</section>
@endsection
