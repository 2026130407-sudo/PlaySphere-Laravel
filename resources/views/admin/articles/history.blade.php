{{-- Every submission and review with its comment, newest first --}}
<section class="card card-body mb-3">
    <h2 class="h5">Submission history</h2>
    @if ($article->histories->isEmpty())
        <p class="mb-0 text-secondary">Not submitted yet.</p>
    @else
        <ol class="list-unstyled mb-0">
            @foreach ($article->histories->reverse() as $step)
                <li class="py-2 text-break {{ $loop->last ? '' : 'border-bottom' }}">
                    <div class="fw-semibold">{{ $step->action->label() }}</div>
                    <div class="small text-secondary">{{ $step->admin?->name ?? 'Removed account' }} · <x-date :value="$step->created_at" /></div>
                    @if ($step->note)<blockquote class="review-note mb-0 mt-2">{{ $step->note }}</blockquote>@endif
                </li>
            @endforeach
        </ol>
    @endif
</section>
