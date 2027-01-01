@extends('admin.layouts.app')
@section('title', 'Users')

@section('content')
@php
    use App\Services\Users\PlayerFilters;
@endphp
<p class="text-secondary">Everybody who registered on PlaySphere. This section is read-only: XP, points and accounts cannot be changed here.</p>

<form class="card card-body mb-3" method="GET" action="{{ route('admin.users.index') }}" role="search" aria-label="Search and filter users">
    <div class="row g-3 align-items-end">
        <div class="col-12 col-xl">
            <label class="form-label" for="search">Player name or email</label>
            <input class="form-control" id="search" name="search" type="search" maxlength="100" value="{{ $filters['search'] }}" autocomplete="off">
        </div>
        <div class="col-sm-6 col-lg-4 col-xl-2"><x-select filter name="role" label="Role" empty="All roles" :options="PlayerFilters::ROLES" :value="$filters['role']" /></div>
        <div class="col-sm-6 col-lg-4 col-xl-2"><x-select filter name="status" label="Account status" empty="All statuses" :options="PlayerFilters::STATUSES" :value="$filters['status']" /></div>
        <div class="col-sm-6 col-lg-4 col-xl-3"><x-select filter name="sort" label="Order" :options="array_map(fn (array $sort) => $sort[0], PlayerFilters::SORTS)" :value="$filters['sort']" /></div>
        <div class="col-12 col-xl-auto d-flex gap-2">
            <button class="btn btn-primary" type="submit">Search</button>
            @if ($active)<a class="btn btn-outline-secondary" href="{{ route('admin.users.index') }}">Clear</a>@endif
        </div>
    </div>
</form>

<p class="text-secondary" role="status">{{ $players->total() }} {{ Str::plural('user', $players->total()) }} {{ array_diff_key($active, ['sort' => '']) ? 'found' : 'registered' }}</p>

@if ($players->isEmpty())
    <div class="card card-body text-center py-5"><p class="mb-0">{{ $active ? 'No user matches your search.' : 'Nobody has registered yet.' }}</p></div>
@else
    <div class="card overflow-hidden mb-3">
        <table class="table table-hover align-middle mb-0 table-stack">
            <thead>
                <tr>
                    <th scope="col">Player name</th><th scope="col">Email</th><th scope="col">Role</th>
                    <th class="text-xl-end" scope="col">XP</th><th class="text-xl-end" scope="col">Points</th><th class="text-xl-end" scope="col">Level</th><th class="text-xl-end" scope="col">Games played</th>
                    <th scope="col">Status</th><th scope="col">Registered</th><th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($players as $player)
                    <tr>
                        <td class="text-break"><a class="fw-semibold" href="{{ route('admin.users.show', $player->id) }}">{{ $player->username }}</a></td>
                        <td class="text-break" data-label="Email">{{ $player->email }}</td>
                        <td data-label="Role">{{ PlayerFilters::ROLES['player'] }}</td>
                        <td class="text-xl-end number" data-label="XP">{{ number_format($player->xp ?? 0) }}</td>
                        <td class="text-xl-end number" data-label="Points">{{ number_format($player->points ?? 0) }}</td>
                        <td class="text-xl-end number" data-label="Level">{{ $player->level ?? 1 }}</td>
                        <td class="text-xl-end number" data-label="Games played">{{ number_format($player->completions_count) }}</td>
                        <td data-label="Status"><x-account-status :account="$player" /></td>
                        <td data-label="Registered"><x-date :value="$player->created_at" :time="false" /></td>
                        <td data-label="Actions"><a class="btn btn-outline-primary btn-sm text-nowrap" href="{{ route('admin.users.show', $player->id) }}" aria-label="View details of {{ $player->username }}">View details</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $players->links() }}
@endif
@endsection
