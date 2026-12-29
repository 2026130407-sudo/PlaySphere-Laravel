@php($cover = App\Services\Games\GameImages::adminUrl($game))
@if ($cover)<img class="game-cover {{ ($small ?? false) ? 'game-cover-small' : '' }}" src="{{ $cover }}" alt="{{ ($small ?? false) ? '' : 'Cover of '.$game->title }}" width="960" height="576" loading="lazy">@else<span class="small text-secondary">No cover</span>@endif
