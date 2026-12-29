@extends('admin.layouts.app')
@section('title', $game ? 'Edit game' : 'Add new game')

@section('content')
@include('admin.games.tabs')
@php
    use App\Enums\GameSource;
    $source = $game?->source->value ?? (string) old('source', 'upload');
    $kinds = [
        ['upload', 'HTML5 ZIP file', 'A game with its own files. PlaySphere checks the ZIP file, stores it safely and runs it in a closed frame. It cannot earn XP or points.'],
        ['external', 'External address', 'A game that stays on another website and is shown in a frame. The website must be approved first. It cannot earn XP or points.'],
        ['builtin', 'Built-in game', 'The games that came with PlaySphere. They are in the library already, so no second copy is made: choose one to manage it.'],
    ];
@endphp
<div class="alert alert-danger" role="alert" data-form-error @if (! $errors->any()) hidden @endif>The game was not saved. Please correct the marked fields.</div>

@if ($game?->status === App\Enums\GameStatus::Published)
    <div class="alert alert-warning">This game is published. Players see your changes at once.</div>
@endif

{{-- novalidate: the server checks everything and shows one clear message per field --}}
<form method="POST" action="{{ $game ? route('admin.games.update', $game) : route('admin.games.store') }}" enctype="multipart/form-data" novalidate data-game-form>
    @csrf
    @if ($game) @method('PUT') @endif
    <div class="row g-3">
        @unless ($game)
            <div class="col-12">
                <fieldset class="card card-body">
                    <legend class="h5">Where does the game come from?</legend>
                    <div class="row g-3">
                        @foreach ($kinds as [$value, $label, $text])
                            <div class="col-lg-4"><div class="form-check h-100"><input class="form-check-input" type="radio" name="source" id="source-{{ $value }}" value="{{ $value }}" aria-describedby="source-{{ $value }}-help" @checked($source === $value)><label class="form-check-label fw-semibold" for="source-{{ $value }}">{{ $label }}</label><div class="small text-secondary" id="source-{{ $value }}-help">{{ $text }}</div></div></div>
                        @endforeach
                    </div>
                    <div class="text-danger small mt-2" data-error-for="source" role="alert">@error('source'){{ $message }}@enderror</div>
                </fieldset>
            </div>
            <div class="col-12" data-source="builtin" @if ($source !== 'builtin') hidden @endif>
                <section class="card card-body">
                    <h2 class="h5">Built-in games</h2>
                    <p class="text-secondary">Open a game to change its details, cover, rewards or status. Its code and its files stay as they are.</p>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($builtin as $code => $title)<a class="btn btn-outline-primary" href="{{ route('admin.games.show', $code) }}">{{ $title }}</a>@endforeach
                    </div>
                </section>
            </div>
        @endunless

        @if (! $game || $game->source !== GameSource::Builtin)
            <div class="col-12" data-source="{{ $game ? $source : 'upload external' }}" @if ($source === 'builtin') hidden @endif>
                <section class="card card-body">
                    <h2 class="h5">Game</h2>
                    @unless ($game)<div data-source="upload" @if ($source !== 'upload') hidden @endif>@include('admin.games.package')</div>@endunless
                    @if ($game?->source === GameSource::Upload)
                        <p class="mb-0">New ZIP files are uploaded under <a href="{{ route('admin.games.show', $game) }}#versions">Versions</a>. Every upload is checked and kept as its own version.</p>
                    @endif
                    @if (! $game || $game->source === GameSource::External)
                        <div data-source="external" @if ($source !== 'external') hidden @endif>
                            <x-field name="external_url" label="Address of the game" type="url" maxlength="500" placeholder="https://" :value="$game?->external_url" help="Only https and only an approved website. PlaySphere cannot check whether the website allows to be shown in a frame; the preview shows it." />
                            <x-field name="embed_title" label="Title of the frame (optional)" maxlength="100" :required="false" :value="$game?->embed_title" help="Read out by screen readers. Without it the title of the game is used." />
                            <p class="mb-0"><strong>Approved websites:</strong> {{ $websites->isEmpty() ? 'none yet. A Super Admin adds them under “Approved websites”.' : $websites->implode(', ') }}</p>
                        </div>
                    @endif
                </section>
            </div>
        @endif

        <div class="col-xl-8" data-source="{{ $game ? $source : 'upload external' }}" @if (! $game && $source === 'builtin') hidden @endif>
            <section class="card card-body h-100">
                <h2 class="h5">Details</h2>
                <x-field name="title" label="Title" maxlength="60" :value="$game?->title" />
                <x-textarea name="description" label="Short description" rows="2" maxlength="255" :value="$game?->description" help="One or two sentences for the card in the Game Library." />
                <x-textarea name="full_description" label="Full description (optional)" rows="5" maxlength="5000" :required="false" :value="$game?->full_description" help="Shown under “Help” while playing." />
                <x-textarea name="controls" label="Instructions" rows="3" maxlength="1000" :value="$game?->controls" help="Which keys, mouse or touch gestures the game uses." />
                <x-field name="tags" label="Tags (optional)" maxlength="255" :required="false" :value="$game?->tags" help="Up to {{ App\Http\Requests\Admin\GameRequest::MAX_TAGS }}, with a comma between them. Players can search for them." />
            </section>
        </div>
        <div class="col-xl-4" data-source="{{ $game ? $source : 'upload external' }}" @if (! $game && $source === 'builtin') hidden @endif>
            <section class="card card-body h-100">
                <h2 class="h5">Library</h2>
                <x-select name="category" label="Category" empty="Choose a category" :options="$categories" :value="$game?->category" />
                <x-select name="difficulty" label="Difficulty" empty="Choose a level" :options="$difficulties" :value="$game?->difficulty?->value" />
                <x-field name="duration" label="Estimated time in minutes" maxlength="9" :value="$game ? Str::before($game->duration, ' ') : ''" help="For example 10, 5-15 or 5+." />
                <div class="mb-3">
                    <label class="form-label" for="cover">Cover{{ $game ? '' : ' picture' }}</label>
                    @if ($game) @include('admin.games.cover') @endif
                    <input class="form-control mt-2 @error('cover') is-invalid @enderror" id="cover" name="cover" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="cover-help cover-error" @error('cover') aria-invalid="true" @enderror>
                    <div class="text-danger small" id="cover-error" data-error-for="cover" role="alert">@error('cover'){{ $message }}@enderror</div>
                    <div class="form-text" id="cover-help">JPG, PNG or WebP, at least 400 × 240 pixels and at most 4 MB. Best shape: 5 to 3, for example 960 × 576.@if ($game) Without a new picture the cover stays.@endif</div>
                </div>
                <div>
                    <label class="form-label" for="picture">Preview picture (optional)</label>
                    @if ($game?->picture_path)<img class="game-cover" src="{{ App\Services\Games\GameImages::adminUrl($game, 'picture') }}" alt="Current preview picture" width="960" height="576">@endif
                    <input class="form-control mt-2 @error('picture') is-invalid @enderror" id="picture" name="picture" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="picture-help picture-error" @error('picture') aria-invalid="true" @enderror>
                    <div class="text-danger small" id="picture-error" data-error-for="picture" role="alert">@error('picture'){{ $message }}@enderror</div>
                    <div class="form-text" id="picture-help">A picture of the running game, shown under “Help”.</div>
                    @if ($game?->picture_path)<div class="form-check mt-2"><input class="form-check-input" id="remove_picture" name="remove_picture" type="checkbox" value="1" @checked(old('remove_picture'))><label class="form-check-label" for="remove_picture">Remove the preview picture</label></div>@endif
                </div>
            </section>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2 mt-3">
        <button class="btn btn-primary" type="submit" data-source="{{ $game ? $source : 'upload external' }}" @if (! $game && $source === 'builtin') hidden @endif>{{ $game ? 'Save changes' : 'Save game' }}</button>
        <a class="btn btn-outline-secondary" href="{{ $game ? route('admin.games.show', $game) : route('admin.games.index') }}">Cancel</a>
    </div>
    @unless ($game)<p class="small text-secondary mt-2 mb-0">A new game is never published at once. Preview it first; a Super Admin publishes it.</p>@endunless
</form>
@endsection
