@if (isset($state['daily']))
    <form method="POST" action="{{ route('daily.store') }}" class="inline">@csrf <button class="button primary" type="submit" style="min-height:36px">Retry today's challenge</button></form>
@elseif (! $game->isMultiplayer())
    <form method="POST" action="{{ route('games.store') }}" class="inline">
        @csrf
        <input type="hidden" name="opponents" value="{{ count(array_filter($state['players'], fn ($pl) => empty($pl['neutral']))) - 1 }}">
        <input type="hidden" name="difficulty" value="{{ $engine->difficulty() }}">
        <input type="hidden" name="map" value="{{ $state['map'] }}">
        @foreach ($state['rules'] ?? [] as $rule)<input type="hidden" name="rules[]" value="{{ $rule }}">@endforeach
        <button class="button primary" type="submit" style="min-height:36px">Rematch — same setup</button>
    </form>
@endif
