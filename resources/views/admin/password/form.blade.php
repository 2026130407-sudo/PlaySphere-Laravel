@extends('admin.layouts.app')
@section('title', $account ? 'Reset password' : 'Change your password')

@section('content')
<form class="card card-body" style="max-width: 36rem" method="POST" action="{{ $account ? route('admin.admins.password.update', $account) : route('admin.password.update') }}" novalidate>
    @csrf
    @method('PUT')
    <p>
        @if ($account)
            New password for <strong>{{ $account->name }}</strong>. They will be logged out everywhere.
        @else
            Your other devices will be logged out.
        @endif
    </p>
    <x-field name="current_password" :label="$account ? 'Your own password' : 'Current password'" type="password" maxlength="72" autocomplete="current-password" :help="$account ? 'To confirm that it is you.' : null" />
    <x-field name="password" label="New password" type="password" maxlength="72" autocomplete="new-password" help="At least 8 characters, with letters and numbers." />
    <x-field name="password_confirmation" label="Repeat the new password" type="password" maxlength="72" autocomplete="new-password" />
    <div class="d-flex gap-2">
        <button class="btn btn-primary" type="submit">{{ $account ? 'Reset password' : 'Change password' }}</button>
        <a class="btn btn-outline-secondary" href="{{ $account ? route('admin.admins.show', $account) : route('admin.dashboard') }}">Cancel</a>
    </div>
</form>
@endsection
