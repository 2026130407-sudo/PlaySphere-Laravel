<?php

namespace App\Http\Requests\Admin;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Services\ArticleContent;
use App\Services\ArticleImages;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Checks the article form, for new and for existing articles. */
class ArticleRequest extends FormRequest
{
    public const MAX_SOURCES = 20;

    public function authorize(): bool
    {
        $article = $this->route('article');

        return $article ? $this->user()->can('update', $article) : $this->user()->can('create', Article::class);
    }

    /** The button "Submit for review" was used instead of "Save". */
    public function submits(): bool
    {
        return $this->input('next') === 'submit';
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['sources' => self::filledSources($this->input('sources'))]);
    }

    public function rules(): array
    {
        // an article that is submitted or already published needs a source, a draft does not
        $needsSource = $this->submits() || $this->route('article')?->status === ArticleStatus::Published;

        return [
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'category_id' => ['required', 'integer', Rule::exists(ArticleCategory::class, 'id')],
            'intro' => ['required', 'string', 'max:500'],
            'content' => ['bail', 'required', 'string', 'max:20000', $this->contentHasText(...)],
            'image' => ArticleImages::RULES,
            'remove_image' => ['nullable', 'boolean'],
            // the status only changes through submitting and reviewing
            'status' => ['prohibited'],
            'sources' => [$needsSource ? 'required' : 'present', 'array', 'max:'.self::MAX_SOURCES],
            'sources.*.title' => ['required', 'string', 'max:200'],
            'sources.*.url' => ['bail', 'required', 'string', 'max:500', 'url:http,https'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required' => 'Choose a category.',
            'category_id.exists' => 'This category no longer exists. Choose another one.',
            'status.prohibited' => 'The status can only change by submitting and reviewing the article.',
            'image.max' => 'The picture is larger than 4 MB. Choose a smaller one.',
            'image.dimensions' => 'The picture must be between 640 × 360 and 4000 × 4000 pixels.',
            'image.*' => 'Choose a picture in the format JPG, PNG or WebP.',
            'sources.required' => 'Add at least one source.',
            'sources.max' => 'An article can have at most '.self::MAX_SOURCES.' sources.',
            'sources.*.title.required' => 'Source :position needs a title.',
            'sources.*.title.max' => 'The title of source :position is too long.',
            'sources.*.url.required' => 'Source :position needs a link.',
            'sources.*.url.url' => 'The link of source :position must start with http:// or https:// and be complete.',
            'sources.*.url.max' => 'The link of source :position is too long.',
        ];
    }

    public function attributes(): array
    {
        return ['intro' => 'introduction'];
    }

    /** Source rows with something in them, numbered from 0. Also used to show the rows again after an error. */
    public static function filledSources(mixed $rows): array
    {
        return collect(is_array($rows) ? $rows : [])
            ->map(fn ($row) => [
                'title' => is_string($row['title'] ?? null) ? $row['title'] : '',
                'url' => is_string($row['url'] ?? null) ? $row['url'] : '',
            ])
            ->filter(fn (array $row) => $row['title'] !== '' || $row['url'] !== '')
            ->values()->all();
    }

    private function contentHasText(string $attribute, mixed $value, Closure $fail): void
    {
        $content = app(ArticleContent::class);

        if (! $content->hasText($content->toBlocks($value))) {
            $fail('The content needs some text, not only headings or marks.');
        }
    }
}
