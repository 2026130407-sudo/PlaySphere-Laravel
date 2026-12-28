@extends('admin.layouts.app')
@section('title', $category->exists ? 'Edit category' : 'New category')

@section('content')
<form class="card card-body" style="max-width: 36rem" method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" novalidate>
    @csrf
    @if ($category->exists) @method('PUT') @endif
    <div class="mb-3">
        <label class="form-label" for="name">Name</label>
        <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" maxlength="60" required autofocus value="{{ old('name', $category->name) }}" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
        @error('name')<div class="invalid-feedback" id="name-error" role="alert">{{ $message }}</div>@enderror
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-primary" type="submit">{{ $category->exists ? 'Save changes' : 'Create category' }}</button>
        <a class="btn btn-outline-secondary" href="{{ route('admin.categories.index') }}">Cancel</a>
    </div>
</form>
@endsection
