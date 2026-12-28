<?php

namespace App\Services;

use App\Enums\ArticleStatus;
use App\Models\Admin;
use App\Models\Article;
use App\Models\ArticleCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** The search and filters of the article list. The page and the PDF both use this class, so they always agree. */
class ArticleFilters
{
    /** @param array{search: string, category: string, status: string, author: string} $values */
    private function __construct(public readonly array $values, private Admin $admin) {}

    /** Reads the values from the address. Anything unusable is ignored. */
    public static function fromRequest(Request $request): self
    {
        $text = fn (string $key) => is_string($request->query($key)) ? trim($request->query($key)) : '';

        return new self([
            'search' => mb_substr($text('search'), 0, 100),
            'category' => ctype_digit($text('category')) ? $text('category') : '',
            'status' => ArticleStatus::tryFrom($text('status'))?->value ?? '',
            'author' => ctype_digit($text('author')) || $text('author') === 'none' ? $text('author') : '',
        ], $request->user());
    }

    /** Only the values that are in use, for links. "0" is a value too. */
    public function active(): array
    {
        return array_filter($this->values, fn (string $value) => $value !== '');
    }

    /** The matching articles this administrator may read, in the order of the list. The id decides between equal times, so the order is fixed. */
    public function query(): Builder
    {
        return Article::with(['category', 'author'])->visibleTo($this->admin)->filter($this->values)->latest('updated_at')->latest('id');
    }

    /** The filters in words, for the PDF: ['Category' => 'Sleep and Rest', ...] */
    public function describe(): array
    {
        $words = [
            'search' => ['Search', fn (string $value) => '“'.$value.'”'],
            'category' => ['Category', fn (string $value) => ArticleCategory::find($value)?->name ?? 'Unknown category'],
            'status' => ['Status', fn (string $value) => ArticleStatus::from($value)->label()],
            'author' => ['Author', fn (string $value) => $value === 'none' ? 'No author' : (Admin::find($value)?->name ?? 'Unknown author')],
        ];

        return collect($this->active())->mapWithKeys(fn (string $value, string $key) => [$words[$key][0] => $words[$key][1]($value)])->all();
    }
}
