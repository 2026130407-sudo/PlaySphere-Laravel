@extends('admin.layouts.app')
@section('title', 'All games')

@section('content')
@include('admin.games.tabs')
@php
    $names = fn (array $cases) => array_combine(array_column($cases, 'value'), array_map(fn ($case) => $case->label(), $cases));
@endphp
<form class="card card-body mb-3" method="GET" action="{{ route('admin.games.all') }}" role="search" aria-label="Search and filter games">
    <div class="row g-3 align-items-end">
        <div class="col-12 col-lg-8 col-xl-6">
            <label class="form-label" for="search">Title, description, category, tag or source</label>
            <input class="form-control" id="search" name="search" type="search" maxlength="100" value="{{ $filters['search'] }}">
        </div>
        <div class="col-sm-6 col-lg-4 col-xl-3"><x-select filter name="status" label="Status" empty="All statuses" :options="$names(App\Enums\GameStatus::cases()) + ['deleted' => 'Deleted']" :value="$filters['status']" /></div>
        <div class="col-sm-6 col-lg-4 col-xl-3"><x-select filter name="source" label="Source" empty="All sources" :options="$names(App\Enums\GameSource::cases())" :value="$filters['source']" /></div>
        <div class="col-sm-6 col-lg-4 col-xl"><x-select filter name="category" label="Category" empty="All categories" :options="$categories" :value="$filters['category']" /></div>
        <div class="col-sm-6 col-lg-4 col-xl"><x-select filter name="difficulty" label="Difficulty" empty="All levels" :options="$names(App\Enums\Difficulty::cases())" :value="$filters['difficulty']" /></div>
        <div class="col-sm-6 col-lg-4 col-xl"><x-select filter name="rewards" label="Rewards" empty="All games" :options="['yes' => 'With rewards', 'no' => 'Without rewards']" :value="$filters['rewards']" /></div>
        <div class="col-sm-6 col-lg-4 col-xl"><x-select filter name="sort" label="Order" :options="App\Services\Games\GameFilters::SORTS" :value="$filters['sort']" /></div>
        <div class="col-sm-6 col-lg-4 col-xl-auto d-flex gap-2">
            <button class="btn btn-primary" type="submit">Search</button>
            @if ($active)<a class="btn btn-outline-secondary" href="{{ route('admin.games.all') }}">Clear</a>@endif
        </div>
    </div>
</form>

<p class="text-secondary" role="status">{{ $games->total() }} {{ Str::plural('game', $games->total()) }} {{ $active ? 'found' : 'in total' }}</p>

@if ($games->isEmpty())
    <div class="card card-body text-center py-5"><p class="mb-0">{{ $active ? 'No game matches your search. Try fewer filters.' : 'There are no games yet.' }}</p></div>
@else
    <div class="card overflow-hidden mb-3">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th class="d-none d-sm-table-cell" scope="col">Cover</th><th scope="col">Title</th>
                    <th class="d-none d-xl-table-cell" scope="col">Category</th><th class="d-none d-xl-table-cell" scope="col">Difficulty</th>
                    <th class="d-none d-lg-table-cell" scope="col">Source</th><th class="d-none d-md-table-cell" scope="col">Status</th>
                    <th class="d-none d-lg-table-cell" scope="col">Rewards</th><th class="text-end" scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($games as $game)
                    <tr>
                        <td class="d-none d-sm-table-cell">@include('admin.games.cover', ['small' => true])</td>
                        <td class="text-break">
                            <a class="fw-semibold" href="{{ route('admin.games.show', $game) }}">{{ $game->title }}</a>
                            {{-- on small screens the hidden columns are shown below the title --}}
                            <div class="small text-secondary d-xl-none">{{ $game->category }} · {{ $game->difficulty?->label() ?? 'No level' }}<span class="d-lg-none"> · {{ $game->source->label() }} · {{ $game->earns_rewards ? 'Rewards' : 'No rewards' }}</span></div>
                            <div class="small d-md-none mt-1">@include('admin.games.status')</div>
                        </td>
                        <td class="d-none d-xl-table-cell">{{ $game->category }}</td>
                        <td class="d-none d-xl-table-cell">{{ $game->difficulty?->label() }}</td>
                        <td class="d-none d-lg-table-cell">{{ $game->source->label() }}</td>
                        <td class="d-none d-md-table-cell">@include('admin.games.status')</td>
                        <td class="d-none d-lg-table-cell">{{ $game->earns_rewards ? 'Yes' : 'No' }}</td>
                        <td>
                            <div class="d-flex gap-2 justify-content-end">
                                @can('preview', $game)
                                    @if ($game->source !== App\Enums\GameSource::Upload || $game->active_version_id)
                                        <a class="btn btn-outline-primary" href="{{ route('admin.games.preview', $game) }}" aria-label="Preview {{ $game->title }}" title="Preview"><i class="bi bi-play" aria-hidden="true"></i></a>
                                    @endif
                                @endcan
                                @can('update', $game)
                                    <a class="btn btn-outline-primary" href="{{ route('admin.games.edit', $game) }}" aria-label="Edit {{ $game->title }}" title="Edit"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                                @else
                                    <a class="btn btn-outline-primary" href="{{ route('admin.games.show', $game) }}" aria-label="View {{ $game->title }}" title="View"><i class="bi bi-eye" aria-hidden="true"></i></a>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $games->links() }}
@endif
@endsection
