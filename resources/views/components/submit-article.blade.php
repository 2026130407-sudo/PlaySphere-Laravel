@props(['article', 'small' => false])
<form method="POST" action="{{ route('admin.articles.submit', $article) }}">
    @csrf
    <button class="btn btn-primary {{ $small ? 'btn-sm' : '' }}" type="submit" aria-label="{{ $article->status === App\Enums\ArticleStatus::Returned ? 'Submit again' : 'Submit for review' }}: {{ $article->title }}"><i class="bi bi-send me-1" aria-hidden="true"></i>{{ $article->status === App\Enums\ArticleStatus::Returned ? 'Submit again' : ($small ? 'Submit' : 'Submit for review') }}</button>
</form>
