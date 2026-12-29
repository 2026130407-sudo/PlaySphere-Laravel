@extends('admin.layouts.app')
@section('title', $game->title)

@section('content')
@include('admin.games.tabs')
@php
    use App\Enums\GameSource;
    use App\Enums\GameStatus;
    use App\Enums\VersionStatus;
    $may = auth()->user()->can(...);
    $publish = $may('publish', $game);
    $live = $game->status === GameStatus::Published;
    $playable = $game->source !== GameSource::Upload || $game->active_version_id;
    // the confirmation for an external game is given in the preview
    $unseen = $game->source === GameSource::External && ! $game->embed_checked_at;
@endphp
<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
    <a href="{{ route('admin.games.all') }}"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to all games</a>
    <div class="d-flex flex-wrap gap-2">
        @if ($playable && $may('preview', $game))
            <a class="btn btn-outline-primary" href="{{ route('admin.games.preview', $game) }}"><i class="bi bi-play me-1" aria-hidden="true"></i>Preview game</a>
        @endif
        @if ($may('update', $game))
            <a class="btn btn-outline-primary" href="{{ route('admin.games.edit', $game) }}"><i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit</a>
        @endif
        @if ($publish && $game->trashed())
            <x-step-button :action="route('admin.games.restore', $game)" title="Restore this game?" text="“{{ $game->title }}” will be in the list again. Players see it only after it is published." button="Restore">Restore</x-step-button>
        @elseif ($publish)
            @if ($game->status->isPublishable() && ! $missing)
                <x-step-button look="primary" :action="route('admin.games.publish', $game)" title="Publish this game?" text="Every player will see “{{ $game->title }}” in the Game Library." button="Publish game"><i class="bi bi-check-lg me-1" aria-hidden="true"></i>Publish game</x-step-button>
            @endif
            @if ($live)
                <x-step-button :action="route('admin.games.unpublish', $game)" title="Unpublish this game?" text="Players will not see “{{ $game->title }}” any more. Their records are kept." button="Unpublish">Unpublish</x-step-button>
            @endif
            @if ($game->status === GameStatus::Archived)
                <x-step-button :action="route('admin.games.restore', $game)" title="Restore this game?" text="“{{ $game->title }}” leaves the archive. Players see it only after it is published." button="Restore">Restore</x-step-button>
            @elseif ($game->status !== GameStatus::Validating)
                <x-step-button :action="route('admin.games.archive', $game)" title="Archive this game?" text="“{{ $game->title }}” will be put away{{ $live ? ' and players will not see it any more' : '' }}. The records of players are kept and the game can be restored." button="Archive">Archive</x-step-button>
            @endif
            @if ($game->source !== GameSource::Builtin && in_array($game->status, [GameStatus::Draft, GameStatus::Ready, GameStatus::Failed, GameStatus::Archived], true))
                <x-step-button look="outline-danger" method="DELETE" :action="route('admin.games.destroy', $game)" title="Delete this game?" text="“{{ $game->title }}” will be removed from the list. Records of players, versions and files are kept, so the game can be restored." button="Delete game"><i class="bi bi-trash me-1" aria-hidden="true"></i>Delete</x-step-button>
            @endif
        @endif
    </div>
</div>

@if ($game->trashed())
    <div class="alert alert-warning">This game was deleted. It can be restored.</div>
@elseif ($game->status === GameStatus::Failed)
    <div class="alert alert-danger">The last ZIP file was refused, so this game cannot be previewed or published. Upload a corrected file under Versions.</div>
@elseif ($missing)
    <div class="alert alert-warning">Before this game can be published it still needs {{ implode(', ', $missing) }}.@if ($unseen && $may('preview', $game)) <a href="{{ route('admin.games.preview', $game) }}">Open the preview</a>@endif</div>
@elseif (! $publish && $game->status->isPublishable())
    <div class="alert alert-info">This game is ready. A Super Admin can publish it.</div>
@endif

<div class="row g-3">
    <div class="col-xl-8">
        <section class="card card-body mb-3">
            <h2 class="h5">Details</h2>
            <p class="mb-2">{{ $game->description }}</p>
            @if ($game->full_description)<p class="review-text mb-2">{{ $game->full_description }}</p>@endif
            <dl class="row mb-0">
                <dt class="col-sm-4">Instructions</dt><dd class="col-sm-8 review-text">{{ $game->controls }}</dd>
                <dt class="col-sm-4">Category</dt><dd class="col-sm-8">{{ $game->category }}</dd>
                <dt class="col-sm-4">Difficulty</dt><dd class="col-sm-8">{{ $game->difficulty?->label() ?? 'Not set' }}</dd>
                <dt class="col-sm-4">Estimated time</dt><dd class="col-sm-8">{{ $game->duration }}</dd>
                <dt class="col-sm-4">Tags</dt><dd class="col-sm-8">{{ $game->tags ?: 'None' }}</dd>
                @if ($game->source === GameSource::External)
                    <dt class="col-sm-4">Address</dt><dd class="col-sm-8 text-break">{{ $game->external_url }}</dd>
                    <dt class="col-sm-4">Website</dt><dd class="col-sm-8">{{ $game->provider->name }} ({{ $game->provider->domain }}){{ $game->provider->is_active ? '' : ' – switched off, so players cannot open this game' }}</dd>
                    <dt class="col-sm-4">Seen in the preview</dt><dd class="col-sm-8">@if ($game->embed_checked_at)<x-date :value="$game->embed_checked_at" />@else Not confirmed yet @endif</dd>
                @endif
            </dl>
        </section>

        @if ($game->source === GameSource::Upload)
            <section class="card card-body mb-3" id="versions">
                <h2 class="h5">Versions</h2>
                <p class="text-secondary">Every ZIP file is a version of its own and is never changed. Players get the active version.</p>
                @forelse ($game->versions as $version)
                    <div class="border-bottom py-3 text-break">
                        <div class="d-flex flex-wrap gap-2 align-items-center">
                            <strong>Version {{ $version->number }}</strong> <x-status :status="$version->status" />
                            @if ($version->id === $game->active_version_id)<span class="badge text-bg-primary">Active</span>@endif
                            @if ($version->status === VersionStatus::Ready && ! $game->trashed())
                                <span class="ms-auto d-flex flex-wrap gap-2">
                                    @if ($may('preview', $game))<a class="btn btn-sm btn-outline-primary" href="{{ route('admin.games.preview', [$game, 'version' => $version->number]) }}">Preview<span class="visually-hidden"> version {{ $version->number }}</span></a>@endif
                                    @if ($version->id !== $game->active_version_id)
                                        @if ($may('update', $game))<x-step-button class="btn-sm" :action="route('admin.games.versions.activate', [$game, $version])" title="Activate version {{ $version->number }}?" text="{{ $live ? 'Players get this version from now on.' : 'This version will be previewed and published.' }} The other versions are kept." button="Activate">Activate<span class="visually-hidden"> version {{ $version->number }}</span></x-step-button>@endif
                                        @if ($publish)<x-step-button look="outline-danger" class="btn-sm" method="DELETE" :action="route('admin.games.versions.destroy', [$game, $version])" title="Delete the files of version {{ $version->number }}?" text="The files are deleted and cannot be brought back. The entry stays in this list." button="Delete files">Delete files<span class="visually-hidden"> of version {{ $version->number }}</span></x-step-button>@endif
                                    @endif
                                </span>
                            @endif
                        </div>
                        <div class="small text-secondary">{{ $version->file_name }}, {{ Number::fileSize($version->zip_bytes) }} · {{ $version->uploader?->name ?? 'Unknown' }} · <x-date :value="$version->created_at" /></div>
                        @if ($version->problems)
                            <ul class="text-danger mb-0 mt-2">@foreach ($version->problems as $problem)<li>{{ $problem }}</li>@endforeach</ul>
                        @elseif ($version->summary)
                            <div class="small mt-1">{{ $version->file_count }} {{ Str::plural('file', $version->file_count) }}, {{ Number::fileSize($version->unpacked_bytes) }} unpacked ({{ collect($version->summary['types'])->take(8)->map(fn ($n, $type) => "$n $type")->implode(', ') }}). Start page: <code>{{ $version->entry }}</code></div>
                            @foreach ($version->summary['notes'] as $note)<div class="small mt-1"><strong>Note:</strong> {{ $note }}</div>@endforeach
                        @endif
                    </div>
                @empty
                    <p>No ZIP file has been uploaded yet.</p>
                @endforelse
                @if ($may('upload', $game))
                    <form class="mt-3" method="POST" action="{{ route('admin.games.versions.store', $game) }}" enctype="multipart/form-data" novalidate data-game-form>
                        @csrf
                        <h3 class="h6">Upload a new version</h3>
                        <div class="alert alert-danger" role="alert" data-form-error hidden></div>
                        @include('admin.games.package')
                        <button class="btn btn-primary mt-3" type="submit"><i class="bi bi-upload me-1" aria-hidden="true"></i>Upload and check</button>
                    </form>
                @endif
            </section>
        @endif

        <section class="card card-body">
            <h2 class="h5">Rewards</h2>
            @if (! $game->completion_verified)
                <p class="mb-0"><strong>No rewards.</strong> {{ $game->source === GameSource::Builtin ? 'This game has no end that can be checked, so it has never earned rewards.' : 'This game can be played, but what it says about a result cannot be checked by PlaySphere. So it never gives XP or points, and players see “No rewards”.' }}</p>
            @else
                <p>One reward per player and day for this event: <strong>{{ $game->goal }}</strong>. All games together give at most {{ config('playsphere.game.daily_cap') }} rewards a day. These two limits are the same for every game.</p>
                @if ($publish)
                    <form method="POST" action="{{ route('admin.games.rewards', $game) }}" novalidate>
                        @csrf @method('PATCH')
                        <div class="form-check mb-3"><input class="form-check-input" id="earns" name="earns" type="checkbox" value="1" @checked($errors->any() ? old('earns') : $game->earns_rewards)><label class="form-check-label" for="earns">This game gives rewards</label></div>
                        <div class="row"><div class="col-sm-6"><x-field name="xp" label="XP" type="number" min="1" :max="config('games.max_reward_xp')" :value="$amounts[0]" :help="'Usually '.config('playsphere.game.xp').', at most '.config('games.max_reward_xp').'.'" /></div>
                            <div class="col-sm-6"><x-field name="points" label="Points" type="number" min="0" :max="config('games.max_reward_points')" :value="$amounts[1]" :help="'Usually '.config('playsphere.game.points').', at most '.config('games.max_reward_points').'.'" /></div></div>
                        <button class="btn btn-primary" type="submit">Save rewards</button>
                    </form>
                @else
                    <p class="mb-0">{{ $game->earns_rewards ? $amounts[0].' XP and '.$amounts[1].' points.' : 'Switched off.' }}</p>
                @endif
            @endif
        </section>
    </div>
    <div class="col-xl-4">
        <section class="card card-body mb-3">
            @include('admin.games.cover')
            <dl class="mb-0 mt-3">
                <dt>Status</dt><dd>@include('admin.games.status')</dd>
                <dt>Source</dt><dd>{{ $game->source->label() }}</dd>
                <dt>Code</dt><dd><code>{{ $game->code }}</code></dd>
                <dt>Created</dt><dd>@if ($game->created_at)<x-date :value="$game->created_at" /> by {{ $game->creator?->name ?? 'unknown' }}@else Came with PlaySphere @endif</dd>
                @if ($game->editor)<dt>Last changed</dt><dd><x-date :value="$game->updated_at" /> by {{ $game->editor->name }}</dd>@endif
                @if ($game->published_at)<dt>First published</dt><dd><x-date :value="$game->published_at" />@if ($game->publisher) (last by {{ $game->publisher->name }})@endif</dd>@endif
            </dl>
            @if ($game->picture_path)<img class="game-cover" src="{{ App\Services\Games\GameImages::adminUrl($game, 'picture') }}" alt="Preview picture" width="960" height="576" loading="lazy">@endif
        </section>
        <section class="card card-body mb-3">
            <h2 class="h5">Players</h2>
            <dl class="row mb-0">@foreach ($history as $label => $number)<dt class="col-8">{{ $label }}</dt><dd class="col-4 text-end">{{ number_format($number) }}</dd>@endforeach</dl>
            <p class="small text-secondary mb-0">Players with an account. These records are never deleted here.</p>
        </section>
        <section class="card card-body">
            <div class="d-flex justify-content-between align-items-baseline gap-2"><h2 class="h5">{{ $may('view-all-logs') ? 'Activity' : 'Your activity' }}</h2><a href="{{ route('admin.games.activity', ['game' => $game->code]) }}">View all</a></div>
            @include('admin.logs.short', ['showAdmin' => $may('view-all-logs')])
        </section>
    </div>
</div>
@endsection
