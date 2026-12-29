@extends('admin.layouts.app')
@section('title', $website->exists ? 'Edit website' : 'Approve a website')

@section('content')
@include('admin.games.tabs')
<form class="card card-body" style="max-width: 36rem" method="POST" action="{{ $website->exists ? route('admin.games.websites.update', $website) : route('admin.games.websites.store') }}" novalidate>
    @csrf
    @if ($website->exists)
        @method('PUT')
        <p>Website: <strong class="text-break">{{ $website->domain }}</strong></p>
    @else
        <x-field name="domain" label="Website" maxlength="190" autofocus placeholder="play.example.com" help="The exact name in the address of the game. Other names of the same company are not included." />
    @endif
    <x-field name="name" label="Name for this list" maxlength="60" :value="$website->name" />
    <div class="form-check mb-3"><input class="form-check-input" id="is_active" name="is_active" type="checkbox" value="1" @checked($errors->any() ? old('is_active') : $website->is_active)><label class="form-check-label" for="is_active">Approved. Without this mark players cannot open the games of this website.</label></div>
    <div class="d-flex gap-2"><button class="btn btn-primary" type="submit">{{ $website->exists ? 'Save changes' : 'Approve website' }}</button><a class="btn btn-outline-secondary" href="{{ route('admin.games.websites.index') }}">Cancel</a></div>
</form>
@endsection
