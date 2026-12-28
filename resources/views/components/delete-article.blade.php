@props(['article'])
<button {{ $attributes->merge(['class' => 'btn btn-outline-danger', 'type' => 'button']) }} data-bs-toggle="modal" data-bs-target="#confirm"
    data-action="{{ route('admin.articles.destroy', $article) }}" data-title="Move this article to the bin?"
    data-text="“{{ $article->title }}” will be removed from the list. You can restore it from the bin." data-button="Move to bin">{{ $slot }}</button>
