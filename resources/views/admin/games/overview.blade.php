@extends('admin.layouts.app')
@section('title', 'Game Management')

@section('content')
@include('admin.games.tabs')
<form class="card card-body mb-3" method="GET" action="{{ route('admin.games.all') }}" role="search" aria-label="Search games">
    <label class="form-label" for="search">Search all games</label>
    <div class="d-flex gap-2">
        <input class="form-control" id="search" name="search" type="search" maxlength="100" placeholder="Title, description, category, tag or source">
        <button class="btn btn-primary" type="submit">Search</button>
    </div>
</form>

<div class="row row-cols-2 row-cols-md-3 row-cols-xl-4 g-3 mb-3">
    <x-figure label="All games" :value="$total" :href="route('admin.games.all')" />
    @foreach ($sources as [$source, $count])
        <x-figure :label="$source->label()" :value="$count" :href="route('admin.games.all', ['source' => $source->value])" />
    @endforeach
    @foreach ($statuses as [$status, $count])
        <x-figure :label="$status->label()" :value="$count" :href="route('admin.games.all', ['status' => $status->value])" />
    @endforeach
</div>

<div class="row g-3">
    <div class="col-xl-6">
        <section class="card card-body h-100">
            <h2 class="h5">Newest added games</h2>
            @if ($newest->isEmpty())
                <p class="text-secondary mb-0">No game has been added yet. The built-in games came with PlaySphere.</p>
            @else
                <ul class="list-unstyled mb-0">
                    @foreach ($newest as $game)
                        <li class="py-2 border-bottom text-break"><x-status :status="$game->status" /> <a href="{{ route('admin.games.show', $game) }}">{{ $game->title }}</a>
                            <div class="small text-secondary">{{ $game->source->label() }} · {{ $game->creator?->name ?? 'Unknown' }} · <x-date :value="$game->created_at" /></div></li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
    <div class="col-xl-6">
        <section class="card card-body h-100">
            <div class="d-flex justify-content-between align-items-baseline gap-2"><h2 class="h5">{{ auth()->user()->can('view-all-logs') ? 'Recent game activity' : 'Your recent game activity' }}</h2><a href="{{ route('admin.games.activity') }}">View all</a></div>
            @include('admin.logs.short', ['showAdmin' => auth()->user()->can('view-all-logs')])
        </section>
    </div>
</div>
@endsection
