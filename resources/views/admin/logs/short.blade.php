{{-- A few log entries as a list. $showAdmin: also say who did it --}}
@if ($logs->isEmpty())
    <p class="text-secondary mb-0">No activity yet.</p>
@else
    <ul class="list-unstyled mb-0">
        @foreach ($logs as $log)
            <li class="py-2 border-bottom text-break">
                {{ $log->description }}
                <div class="small text-secondary">@if ($showAdmin){{ $log->admin?->name ?? 'System' }} · @endif<x-date :value="$log->created_at" /></div>
            </li>
        @endforeach
    </ul>
@endif
