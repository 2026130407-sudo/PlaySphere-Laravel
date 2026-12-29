@extends('admin.layouts.app')
@section('title', $category->exists ? 'Edit game category' : 'New game category')

@section('content')
@include('admin.games.tabs')
<form class="card card-body" style="max-width: 36rem" method="POST" action="{{ $category->exists ? route('admin.games.categories.update', $category) : route('admin.games.categories.store') }}" novalidate>
    @csrf
    @if ($category->exists) @method('PUT') @endif
    <x-field name="name" label="Name" maxlength="30" autofocus :value="$category->name" />
    <div class="d-flex gap-2"><button class="btn btn-primary" type="submit">{{ $category->exists ? 'Save changes' : 'Create category' }}</button><a class="btn btn-outline-secondary" href="{{ route('admin.games.categories.index') }}">Cancel</a></div>
</form>
@endsection
