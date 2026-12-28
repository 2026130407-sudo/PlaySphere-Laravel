@props(['article'])
<div class="alert alert-danger">
    <h2 class="h6">Returned for revision</h2>
    <p class="mb-1 review-text">{{ $article->review_note }}</p>
    <p class="small mb-0">@if ($article->reviewed_at)Reviewed <x-date :value="$article->reviewed_at" />. @endif Correct the article and submit it again.</p>
</div>
