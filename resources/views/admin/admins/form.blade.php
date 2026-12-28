@extends('admin.layouts.app')
@section('title', $account ? 'Edit account' : 'New account')

@section('content')
<form class="card card-body" style="max-width: 40rem" method="POST" action="{{ $account ? route('admin.admins.update', $account) : route('admin.admins.store') }}" novalidate>
    @csrf
    @if ($account) @method('PUT') @endif
    <x-field name="name" label="Name" :value="$account?->name" maxlength="100" autocomplete="off" />
    <x-field name="email" label="Email" type="email" :value="$account?->email" maxlength="190" autocomplete="off" />

    @if (! $account || auth()->user()->can('changeRole', $account))
        <div class="mb-3">
            <label class="form-label" for="role">Role</label>
            <select class="form-select @error('role') is-invalid @enderror" id="role" name="role" required aria-describedby="role-help @error('role') role-error @enderror">
                <option value="">Choose a role</option>
                @foreach (App\Http\Requests\Admin\AdminRequest::ROLES as $role)
                    <option value="{{ $role->value }}" @selected(old('role', $account?->role->name->value) === $role->value)>{{ $role->value }}: {{ $role->description() }}</option>
                @endforeach
            </select>
            @error('role')<div class="invalid-feedback" id="role-error">{{ $message }}</div>@enderror
            <div class="form-text" id="role-help">A Super Admin account can only be created on the command line.</div>
        </div>
    @else
        <p>Role: <strong>{{ $account->role->name->value }}</strong> <span class="text-secondary">(cannot be changed)</span></p>
        @error('role')<p class="text-danger" role="alert">{{ $message }}</p>@enderror
    @endif

    @unless ($account)
        <div class="mb-3">
            <label class="form-label" for="status">Status</label>
            <select class="form-select @error('status') is-invalid @enderror" id="status" name="status" @error('status') aria-describedby="status-error" @enderror>
                <option value="active" @selected(old('status') !== 'blocked')>Active</option>
                <option value="blocked" @selected(old('status') === 'blocked')>Blocked</option>
            </select>
            @error('status')<div class="invalid-feedback" id="status-error">{{ $message }}</div>@enderror
        </div>
        <x-field name="password" label="First password" type="password" maxlength="72" autocomplete="new-password" help="At least 8 characters, with letters and numbers. The owner should change it after the first login." />
        <x-field name="password_confirmation" label="Repeat the password" type="password" maxlength="72" autocomplete="new-password" />
    @endunless

    <div class="d-flex gap-2">
        <button class="btn btn-primary" type="submit">{{ $account ? 'Save changes' : 'Create account' }}</button>
        <a class="btn btn-outline-secondary" href="{{ $account ? route('admin.admins.show', $account) : route('admin.admins.index') }}">Cancel</a>
    </div>
</form>
@endsection
