{{-- A few steps of the approval process as a list --}}
@props(['steps', 'empty'])
@if ($steps->isEmpty())
    <p class="text-secondary mb-0">{{ $empty }}</p>
@else
    <ul class="list-unstyled mb-0">
        @foreach ($steps as $step)
            <li class="py-2 text-break {{ $loop->last ? '' : 'border-bottom' }}">
                <a href="{{ route('admin.articles.show', $step->article) }}">{{ $step->article->title }}</a>
                <div class="small text-secondary">{{ $step->action->label() }} · {{ $step->admin?->name ?? 'Removed account' }} · <x-date :value="$step->created_at" /></div>
            </li>
        @endforeach
    </ul>
@endif
