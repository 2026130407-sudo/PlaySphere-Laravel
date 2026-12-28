@extends('admin.layouts.app')
@section('title', 'Categories')

@section('content')
<p><a class="btn btn-primary" href="{{ route('admin.categories.create') }}"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>New category</a></p>

@if ($categories->isEmpty())
    <div class="card card-body text-center py-5"><p class="mb-0">There are no categories on this page.</p></div>
@else
    <div class="card overflow-hidden mb-3">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th scope="col">Name</th><th scope="col">Articles</th><th class="text-end" scope="col">Actions</th></tr>
            </thead>
            <tbody>
                @foreach ($categories as $category)
                    <tr>
                        <td class="text-break"><a class="fw-semibold" href="{{ route('admin.categories.show', $category) }}">{{ $category->name }}</a></td>
                        <td>{{ $category->articles_count }}@if ($category->deleted_articles_count) <span class="small text-secondary">+ {{ $category->deleted_articles_count }} in bin</span>@endif</td>
                        <td>
                            <div class="d-flex gap-2 justify-content-end">
                                <a class="btn btn-outline-primary" href="{{ route('admin.categories.edit', $category) }}" aria-label="Edit {{ $category->name }}" title="Edit"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                                @if ($category->articles_count + $category->deleted_articles_count === 0)
                                    <button class="btn btn-outline-danger" type="button" data-bs-toggle="modal" data-bs-target="#confirm"
                                        data-action="{{ route('admin.categories.destroy', $category) }}" data-title="Delete this category?"
                                        data-text="“{{ $category->name }}” will be deleted. This cannot be undone." data-button="Delete category"
                                        aria-label="Delete {{ $category->name }}" title="Delete"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $categories->links() }}
    <p class="small text-secondary">Only a category without articles can be deleted. Articles in the bin count too.</p>
@endif
@endsection
