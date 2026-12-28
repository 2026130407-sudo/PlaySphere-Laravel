@extends('admin.layouts.app')
@section('title', 'View account')

@section('content')
<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
    <a href="{{ route('admin.admins.index') }}"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to administrators</a>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-primary" href="{{ route('admin.admins.edit', $account) }}"><i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit</a>
        @can('resetPassword', $account)
            <a class="btn btn-outline-primary" href="{{ route('admin.admins.password.edit', $account) }}"><i class="bi bi-key me-1" aria-hidden="true"></i>Reset password</a>
        @endcan
        @if (! $account->is_active)
            <form method="POST" action="{{ route('admin.admins.unblock', $account) }}">
                @csrf
                @method('PATCH')
                <button class="btn btn-outline-primary" type="submit"><i class="bi bi-unlock me-1" aria-hidden="true"></i>Unblock</button>
            </form>
        @elsecan('block', $account)
            <button class="btn btn-outline-danger" type="button" data-bs-toggle="modal" data-bs-target="#confirm" data-method="PATCH"
                data-action="{{ route('admin.admins.block', $account) }}" data-title="Block this account?"
                data-text="{{ $account->name }} will be logged out at once and cannot log in until you unblock the account." data-button="Block account"><i class="bi bi-lock me-1" aria-hidden="true"></i>Block</button>
        @endif
    </div>
</div>
<div class="row g-3">
    <div class="col-xl-5">
        <section class="card card-body text-break">
            <h2 class="h4">{{ $account->name }}</h2>
            <dl class="mb-0">
                <dt>Email</dt><dd>{{ $account->email }}</dd>
                <dt>Role</dt><dd>{{ $account->role->name->value }}</dd>
                <dt>Status</dt><dd><x-account-status :account="$account" /></dd>
                <dt>Articles written</dt><dd>{{ $account->articles_count }}</dd>
                <dt>Last login</dt><dd>@if ($account->last_login_at)<x-date :value="$account->last_login_at" />@else Never @endif</dd>
                <dt>Created</dt><dd class="mb-0"><x-date :value="$account->created_at" /></dd>
            </dl>
        </section>
    </div>
    <div class="col-xl-7">
        <section class="card card-body">
            <div class="d-flex justify-content-between align-items-baseline gap-2">
                <h2 class="h5">Actions by this account</h2>
                <a href="{{ route('admin.logs.index', ['admin' => $account->id]) }}">View all</a>
            </div>
            @include('admin.logs.short', ['showAdmin' => false])
        </section>
    </div>
</div>
@endsection
