@props(['account'])
<span class="badge {{ $account->is_active ? 'text-bg-success' : 'text-bg-danger' }}">{{ $account->is_active ? 'Active' : 'Blocked' }}</span>
