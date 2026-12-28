@extends('admin.layouts.app')
@section('title', $article ? 'Edit article' : 'New article')

@section('content')
@if ($errors->any())
    <div class="alert alert-danger" role="alert">The article was not saved. Please correct the marked fields.</div>
@endif

@if ($article?->status === App\Enums\ArticleStatus::Returned)
    <x-review-note :article="$article" />
@endif

{{-- novalidate: the server checks everything and shows one clear message per field --}}
<form method="POST" action="{{ $article ? route('admin.articles.update', $article) : route('admin.articles.store') }}" enctype="multipart/form-data" novalidate>
    @csrf
    @if ($article) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-xl-8">
            <section class="card card-body">
                <div class="mb-3">
                    <label class="form-label" for="title">Title</label>
                    <input class="form-control @error('title') is-invalid @enderror" id="title" name="title" maxlength="150" required value="{{ old('title', $article?->title) }}" @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
                    @error('title')<div class="invalid-feedback" id="title-error">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="intro">Introduction</label>
                    <textarea class="form-control @error('intro') is-invalid @enderror" id="intro" name="intro" rows="3" maxlength="500" required aria-describedby="intro-help @error('intro') intro-error @enderror" @error('intro') aria-invalid="true" @enderror>{{ old('intro', $article?->intro) }}</textarea>
                    <div class="form-text" id="intro-help">One or two sentences, up to 500 characters.</div>
                    @error('intro')<div class="invalid-feedback" id="intro-error">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="form-label" for="content-text">Content</label>
                    <div class="form-text mt-0 mb-2" id="content-help">
                        Leave an empty line between parts. Start a line with <code>##</code> for a heading, <code>-</code> for a list item or <code>!</code> for a tip, followed by a space.
                    </div>
                    <textarea class="form-control @error('content') is-invalid @enderror" id="content-text" name="content" rows="16" maxlength="20000" required aria-describedby="content-help @error('content') content-error @enderror" @error('content') aria-invalid="true" @enderror>{{ old('content', $content) }}</textarea>
                    @error('content')<div class="invalid-feedback" id="content-error">{{ $message }}</div>@enderror
                </div>
            </section>
        </div>

        <div class="col-xl-4">
            <section class="card card-body">
                <div class="mb-3">
                    <label class="form-label" for="category_id">Category</label>
                    <select class="form-select @error('category_id') is-invalid @enderror" id="category_id" name="category_id" required @error('category_id') aria-invalid="true" aria-describedby="category-error" @enderror>
                        <option value="">Choose a category</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id', $article?->category_id) === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id')<div class="invalid-feedback" id="category-error">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="image">Featured picture (optional)</label>
                    @if ($article)
                        <img class="article-picture mb-2" src="{{ App\View\ArticlePage::picture($article, admin: true) }}" alt="Current picture" width="640" height="360">
                    @endif
                    <input class="form-control @error('image') is-invalid @enderror" id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="image-help @error('image') image-error @enderror" @error('image') aria-invalid="true" @enderror>
                    @error('image')<div class="invalid-feedback" id="image-error">{{ $message }}</div>@enderror
                    <div class="form-text" id="image-help">JPG, PNG or WebP, at least 640 × 360 pixels and at most 4 MB. Without a picture the PlaySphere artwork is shown.</div>
                    @if ($article?->image_path)
                        <div class="form-check mt-2"><input class="form-check-input" id="remove_image" name="remove_image" type="checkbox" value="1" @checked(old('remove_image'))><label class="form-check-label" for="remove_image">Remove the uploaded picture</label></div>
                    @endif
                </div>
                <p class="mb-0">Status: <x-status :status="$article?->status ?? App\Enums\ArticleStatus::Draft" /><br><span class="small text-secondary">{{ $article?->status === App\Enums\ArticleStatus::Published ? 'Your changes are published at once.' : 'An article is published after a Super Admin has approved it.' }}</span></p>
                @error('status')<p class="text-danger mb-0 mt-2" role="alert">{{ $message }}</p>@enderror
            </section>
        </div>

        <div class="col-xl-8">
            <section class="card card-body" aria-labelledby="sources-title">
                <h2 class="h5" id="sources-title">Sources</h2>
                <p class="text-secondary">Add as many as you need, up to {{ App\Http\Requests\Admin\ArticleRequest::MAX_SOURCES }}. At least one is needed before you submit. Empty rows are ignored.</p>
                @error('sources')<p class="text-danger" role="alert">{{ $message }}</p>@enderror
                <div id="sources" data-max="{{ App\Http\Requests\Admin\ArticleRequest::MAX_SOURCES }}">
                    @foreach ($sources ?: [[]] as $i => $source)
                        @include('admin.articles.source-row')
                    @endforeach
                </div>
                <div><button class="btn btn-outline-primary" id="add-source" type="button"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add source</button></div>
                <template id="source-row">@include('admin.articles.source-row', ['i' => '__i__', 'source' => []])</template>
            </section>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 mt-3">
        @php($editable = $article?->status->isEditable() ?? true)
        <button class="btn {{ $editable ? 'btn-outline-primary' : 'btn-primary' }}" type="submit">{{ $article && $article->status !== App\Enums\ArticleStatus::Draft ? 'Save changes' : 'Save as draft' }}</button>
        <button class="btn btn-outline-primary" type="submit" formaction="{{ route('admin.articles.preview') }}" formtarget="_blank"><i class="bi bi-eye me-1" aria-hidden="true"></i>Preview<span class="visually-hidden"> (opens in a new tab)</span></button>
        @if ($editable)
            <button class="btn btn-primary" type="submit" name="next" value="submit"><i class="bi bi-send me-1" aria-hidden="true"></i>{{ $article?->status === App\Enums\ArticleStatus::Returned ? 'Save and submit again' : 'Save and submit for review' }}</button>
        @endif
        <a class="btn btn-outline-secondary" href="{{ $article ? route('admin.articles.show', $article) : route('admin.articles.index') }}">Cancel</a>
    </div>
</form>
@endsection
