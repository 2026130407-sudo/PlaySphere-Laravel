@extends('admin.layouts.app')
@section('title', 'Preview: '.$game->title)

@section('content')
@php
    use App\Enums\GameSource;
    use App\Enums\GameStatus;
    $external = $game->source === GameSource::External;
    // an older version is only looked at; publishing always means the active one
    $current = ! $version || $version->id === $game->active_version_id;
    $publish = $current && $game->status->isPublishable() && auth()->user()->can('publish', $game);
@endphp
<div class="alert alert-info">
    <strong>This is a preview.</strong> The real game runs in a closed frame. Nothing is saved, no player gets XP, points or progress, and the status does not change.
    @if ($version) You see version {{ $version->number }}{{ $current ? '' : ', which is not the active version' }}.@endif
    @if ($game->source === GameSource::Builtin) In this frame the game has no saved games of its own; players open it in the usual way.@endif
</div>
<p class="text-secondary mb-2" data-frame-state role="status">Loading the game…</p>
<iframe class="game-frame" title="{{ $game->embed_title ?: $game->title }}" src="{{ $url }}" sandbox="{{ $sandbox }}" allow="autoplay; fullscreen 'none'; camera 'none'; microphone 'none'; geolocation 'none'; clipboard-read 'none'; clipboard-write 'none'" referrerpolicy="no-referrer" data-game-frame="{{ $external ? 'external' : 'own' }}"></iframe>
@if ($external)
    <p class="mt-2 mb-0">If the frame stays empty or shows an error, the website does not allow to be shown inside other pages. PlaySphere does not go around that rule: do not publish the game then.</p>
@endif

@if ($publish)
    <form id="publish" class="mt-3" method="POST" action="{{ route('admin.games.publish', $game) }}">
        @csrf @method('PATCH')
        @if ($external)
            <div class="form-check"><input class="form-check-input" id="seen" name="seen" type="checkbox" value="1" required><label class="form-check-label" for="seen">I saw the game running in the frame above, and its website allows us to show it.</label></div>
        @endif
    </form>
@endif
<div class="d-flex flex-wrap gap-2 mt-3">
    @if ($publish)<button class="btn btn-primary" type="submit" form="publish"><i class="bi bi-check-lg me-1" aria-hidden="true"></i>Publish game</button>@endif
    @if (in_array($game->status, [GameStatus::Ready, GameStatus::Draft], true) && auth()->user()->can('update', $game))
        <form method="POST" action="{{ route('admin.games.draft', $game) }}">@csrf @method('PATCH')<button class="btn btn-outline-primary" type="submit">Save as draft</button></form>
    @endif
    <button class="btn btn-outline-primary" type="button" data-frame-restart>Restart preview</button>
    <a class="btn btn-outline-secondary" href="{{ route('admin.games.show', $game) }}">{{ $publish ? 'Cancel' : 'Back' }}</a>
</div>
@endsection
