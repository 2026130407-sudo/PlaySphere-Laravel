@extends('admin.layouts.app')
@section('title', 'Approved websites')

@section('content')
@include('admin.games.tabs')
<p class="text-secondary">External games may only come from these websites. Approve a website only if you trust it and if it allows its games to be shown inside other pages.</p>
<p><a class="btn btn-primary" href="{{ route('admin.games.websites.create') }}"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Approve a website</a></p>
@if ($websites->isEmpty())
    <div class="card card-body text-center py-5"><p class="mb-0">No website is approved, so external games cannot be added yet.</p></div>
@else
    <div class="card overflow-hidden mb-3">
        <table class="table align-middle mb-0">
            <thead><tr><th scope="col">Website</th><th scope="col">Status</th><th scope="col">Games</th><th class="text-end" scope="col">Actions</th></tr></thead>
            <tbody>
                @foreach ($websites as $website)
                    <tr>
                        <td class="text-break"><span class="fw-semibold">{{ $website->domain }}</span><div class="small text-secondary">{{ $website->name }}</div></td>
                        <td><span class="badge {{ $website->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $website->is_active ? 'Approved' : 'Off' }}</span></td>
                        <td>{{ $website->games_count }}</td>
                        <td><div class="d-flex gap-2 justify-content-end">
                            <a class="btn btn-outline-primary" href="{{ route('admin.games.websites.edit', $website) }}" aria-label="Edit {{ $website->domain }}" title="Edit"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                            @if (! $website->games_count)
                                <x-step-button look="outline-danger" method="DELETE" :action="route('admin.games.websites.destroy', $website)" title="Remove this website?" text="{{ $website->domain }} will not be approved any more." button="Remove website" aria-label="Remove {{ $website->domain }}"><i class="bi bi-trash" aria-hidden="true"></i></x-step-button>
                            @endif
                        </div></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
