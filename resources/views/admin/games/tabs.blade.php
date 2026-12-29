{{-- The sections of Game Management --}}
@php
    $tabs = array_filter([
        ['admin.games.index', ['admin.games.index'], 'Overview', 'view-games'],
        ['admin.games.all', ['admin.games.all', 'admin.games.show', 'admin.games.edit', 'admin.games.preview'], 'All games', 'view-games'],
        ['admin.games.create', ['admin.games.create'], 'Add new game', 'manage-games'],
        ['admin.games.categories.index', ['admin.games.categories.*'], 'Categories', 'view-games'],
        ['admin.games.uploads', ['admin.games.uploads'], 'Uploads and versions', 'view-games'],
        ['admin.games.websites.index', ['admin.games.websites.*'], 'Approved websites', 'manage-game-providers'],
        ['admin.games.activity', ['admin.games.activity'], 'Game activity', 'view-games'],
    ], fn (array $tab) => auth()->user()->can($tab[3]));
@endphp
<nav class="mb-3" aria-label="Game Management">
    <ul class="nav nav-pills status-tabs gap-2">
        @foreach ($tabs as [$route, $patterns, $text])
            <li class="nav-item"><a class="nav-link {{ request()->routeIs($patterns) ? 'active' : '' }}" href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif>{{ $text }}</a></li>
        @endforeach
    </ul>
</nav>
