@extends('admin.layouts.app')
@section('title', 'Administrators')

@section('content')
<p><a class="btn btn-primary" href="{{ route('admin.admins.create') }}"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>New account</a></p>
<div class="card overflow-hidden mb-3">
    <table class="table table-hover align-middle mb-0">
        <thead>
            <tr>
                <th scope="col">Name</th>
                <th class="d-none d-md-table-cell" scope="col">Role</th>
                <th class="d-none d-md-table-cell" scope="col">Status</th>
                <th class="d-none d-xl-table-cell" scope="col">Last login</th>
                <th class="text-end" scope="col">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($admins as $account)
                <tr>
                    <td class="text-break">
                        <a class="fw-semibold" href="{{ route('admin.admins.show', $account) }}">{{ $account->name }}</a>@if ($account->is(auth()->user())) <span class="text-secondary">(you)</span>@endif
                        <div class="small text-secondary">{{ $account->email }}</div>
                        <div class="small d-md-none mt-1">{{ $account->role->name->value }} <x-account-status :account="$account" /></div>
                    </td>
                    <td class="d-none d-md-table-cell">{{ $account->role->name->value }}</td>
                    <td class="d-none d-md-table-cell"><x-account-status :account="$account" /></td>
                    <td class="d-none d-xl-table-cell">@if ($account->last_login_at)<x-date :value="$account->last_login_at" />@else Never @endif</td>
                    <td class="text-end"><a class="btn btn-outline-primary" href="{{ route('admin.admins.edit', $account) }}" aria-label="Edit {{ $account->name }}" title="Edit"><i class="bi bi-pencil" aria-hidden="true"></i></a></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
{{ $admins->links() }}
<p class="small text-secondary">Accounts are blocked instead of deleted, so their articles and log entries keep their name.</p>
@endsection
