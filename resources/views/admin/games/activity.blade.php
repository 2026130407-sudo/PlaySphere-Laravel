@extends('admin.layouts.app')
@section('title', 'Game activity')

@section('content')
@include('admin.games.tabs')
<p class="text-secondary">{{ auth()->user()->can('view-all-logs') ? 'What administrators did in Game Management.' : 'What you did in Game Management.' }} Entries cannot be changed or deleted. Times are Malaysia time.</p>
@if ($game)<p>Only entries about <strong>{{ $game->title }}</strong>. <a href="{{ route('admin.games.activity') }}">Show all games</a></p>@endif
@if ($logs->isEmpty())
    <div class="card card-body text-center py-5"><p class="mb-0">No entries found.</p></div>
@else
    <div class="card overflow-hidden mb-3">
        <table class="table table-stack align-middle mb-0">
            <thead><tr><th scope="col">What happened</th><th scope="col">Action</th><th scope="col">Record</th><th scope="col">Administrator</th><th scope="col">Time</th></tr></thead>
            <tbody>
                @foreach ($logs as $log)
                    <tr>
                        <td class="text-break">{{ $log->description }}</td>
                        <td data-label="Action">{{ $log->actionLabel() }}</td>
                        <td class="text-break" data-label="Record">@if ($log->subject_code)<a href="{{ route('admin.games.show', $log->subject_code) }}">{{ $log->subjectLabel() }}</a>@else{{ $log->subjectLabel() }}@endif</td>
                        <td data-label="Administrator">{{ $log->admin?->name ?? 'System' }}</td>
                        <td data-label="Time"><x-date :value="$log->created_at" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
@endif
@endsection
