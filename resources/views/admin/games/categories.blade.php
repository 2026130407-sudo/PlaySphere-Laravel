@extends('admin.layouts.app')
@section('title', 'Game categories')

@section('content')
@include('admin.games.tabs')
@can('manage-categories')<p><a class="btn btn-primary" href="{{ route('admin.games.categories.create') }}"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>New category</a></p>@endcan
<div class="card overflow-hidden mb-3">
    <table class="table table-hover align-middle mb-0">
        <thead><tr><th scope="col">Name</th><th scope="col">Games</th>@can('manage-categories')<th class="text-end" scope="col">Actions</th>@endcan</tr></thead>
        <tbody>
            @foreach ($categories as $category)
                <tr>
                    <td class="text-break"><a class="fw-semibold" href="{{ route('admin.games.all', ['category' => $category->name]) }}">{{ $category->name }}</a></td>
                    <td>{{ $category->games_count }}@if ($category->deleted_games_count) <span class="small text-secondary">+ {{ $category->deleted_games_count }} deleted</span>@endif</td>
                    @can('manage-categories')
                        <td><div class="d-flex gap-2 justify-content-end">
                            <a class="btn btn-outline-primary" href="{{ route('admin.games.categories.edit', $category) }}" aria-label="Edit {{ $category->name }}" title="Edit"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                            @if ($category->games_count + $category->deleted_games_count === 0)
                                <x-step-button look="outline-danger" method="DELETE" :action="route('admin.games.categories.destroy', $category)" title="Delete this category?" text="“{{ $category->name }}” will be deleted. This cannot be undone." button="Delete category" aria-label="Delete {{ $category->name }}"><i class="bi bi-trash" aria-hidden="true"></i></x-step-button>
                            @endif
                        </div></td>
                    @endcan
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<p class="small text-secondary">Players only see categories that have a published game. A new name is used by all games of the category at once. Only a category without games can be deleted.</p>
@endsection
