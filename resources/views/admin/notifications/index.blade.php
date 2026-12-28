@extends('admin.layouts.app')
@section('title', 'Notifications')

@section('content')
@if ($notifications->contains('read_at', null))
    <form class="mb-3" method="POST" action="{{ route('admin.notifications.read-all') }}">
        @csrf @method('PATCH')
        <button class="btn btn-outline-primary" type="submit"><i class="bi bi-check2-all me-1" aria-hidden="true"></i>Mark all as read</button>
    </form>
@endif

@if ($notifications->isEmpty())
    <div class="card card-body text-center py-5"><p class="mb-0">You have no notifications.</p></div>
@else
    <ul class="list-group mb-3">
        @foreach ($notifications as $notification)
            <li class="list-group-item d-flex flex-wrap gap-2 align-items-center justify-content-between py-3 {{ $notification->read_at ? '' : 'notification-new' }}">
                <div class="d-flex gap-3 text-break notification-text">
                    <i class="bi bi-{{ $notification->type->icon() }} fs-5" aria-hidden="true"></i>
                    <div>
                        <div class="{{ $notification->read_at ? '' : 'fw-semibold' }}">{{ $notification->message }}</div>
                        <div class="small text-secondary">@if (! $notification->read_at)<span class="badge text-bg-primary me-1">New</span>@endif<x-date :value="$notification->created_at" /></div>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @if (! $notification->read_at)
                        <form method="POST" action="{{ route('admin.notifications.read', $notification) }}">
                            @csrf @method('PATCH')
                            <button class="btn btn-outline-secondary btn-sm" type="submit" aria-label="Mark as read: {{ $notification->message }}">Mark as read</button>
                        </form>
                    @endif
                    @if ($notification->article)
                        <form method="POST" action="{{ route('admin.notifications.open', $notification) }}">
                            @csrf @method('PATCH')
                            <button class="btn btn-outline-primary btn-sm" type="submit" aria-label="Open article: {{ $notification->article->title }}">Open article</button>
                        </form>
                    @endif
                </div>
            </li>
        @endforeach
    </ul>
    {{ $notifications->links() }}
@endif
@endsection
