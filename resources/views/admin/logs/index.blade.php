@extends('admin.layouts.app')
@section('title', 'Activity log')

@section('content')
<p class="text-secondary">{{ $seesAll ? 'Actions of every administrator.' : 'Your own actions.' }} Entries cannot be changed or deleted. Times are Malaysia time.</p>

<form class="card card-body mb-3" method="GET" action="{{ route('admin.logs.index') }}" role="search" aria-label="Filter the activity log">
    <div class="row g-3 align-items-end">
        <div class="col-sm-6 col-xl">
            <label class="form-label" for="action">Action</label>
            <select class="form-select" id="action" name="action">
                <option value="">All actions</option>
                @foreach (App\Enums\ActivityAction::cases() as $action)
                    <option value="{{ $action->value }}" @selected($filters['action'] === $action->value)>{{ $action->label() }}</option>
                @endforeach
            </select>
        </div>
        @if ($seesAll)
            <div class="col-sm-6 col-xl">
                <label class="form-label" for="admin">Administrator</label>
                <select class="form-select" id="admin" name="admin">
                    <option value="">Everyone</option>
                    @foreach ($admins as $admin)
                        <option value="{{ $admin->id }}" @selected($filters['admin'] === (string) $admin->id)>{{ $admin->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="col-sm-6 col-xl-auto">
            <label class="form-label" for="from">From</label>
            <input class="form-control" id="from" name="from" type="date" value="{{ $filters['from'] }}">
        </div>
        <div class="col-sm-6 col-xl-auto">
            <label class="form-label" for="to">To</label>
            <input class="form-control" id="to" name="to" type="date" value="{{ $filters['to'] }}">
        </div>
        <div class="col-12 col-xl-auto d-flex gap-2">
            <button class="btn btn-primary" type="submit">Filter</button>
            @if (array_filter($filters))<a class="btn btn-outline-secondary" href="{{ route('admin.logs.index') }}">Clear</a>@endif
        </div>
    </div>
</form>

<p class="text-secondary" role="status">{{ $logs->total() }} {{ $logs->total() === 1 ? 'entry' : 'entries' }}</p>

@if ($logs->isEmpty())
    <div class="card card-body text-center py-5"><p class="mb-0">No entries found.</p></div>
@else
    <div class="card overflow-hidden mb-3">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">What happened</th>
                    <th class="d-none d-lg-table-cell" scope="col">Action</th>
                    <th class="d-none d-lg-table-cell" scope="col">Record</th>
                    @if ($seesAll)<th class="d-none d-md-table-cell" scope="col">Administrator</th>@endif
                    <th class="d-none d-md-table-cell" scope="col">Time</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($logs as $log)
                    <tr>
                        <td class="text-break">
                            {{ $log->description }}
                            <div class="small text-secondary d-lg-none">{{ $log->actionLabel() }} · {{ $log->subjectLabel() }}</div>
                            <div class="small text-secondary d-md-none">@if ($seesAll){{ $log->admin?->name ?? 'System' }} · @endif<x-date :value="$log->created_at" /></div>
                        </td>
                        <td class="d-none d-lg-table-cell">{{ $log->actionLabel() }}</td>
                        <td class="d-none d-lg-table-cell text-nowrap">{{ $log->subjectLabel() }}</td>
                        @if ($seesAll)<td class="d-none d-md-table-cell text-break">{{ $log->admin?->name ?? 'System' }}</td>@endif
                        <td class="d-none d-md-table-cell"><x-date :value="$log->created_at" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
@endif
@endsection
