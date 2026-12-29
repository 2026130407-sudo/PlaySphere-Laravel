<?php

namespace App\Services\Games;

use App\Enums\Difficulty;
use App\Enums\GameSource;
use App\Enums\GameStatus;
use App\Models\Game;
use App\Models\GameCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** The search, filters and order of the list of games. */
class GameFilters
{
    public const SORTS = ['title' => 'Title', 'newest' => 'Newest first', 'oldest' => 'Oldest first'];

    private function __construct(public readonly array $values) {}

    /** Reads the values from the address. Anything unusable is ignored. */
    public static function fromRequest(Request $request): self
    {
        $text = fn (string $key) => is_string($request->query($key)) ? trim($request->query($key)) : '';
        $category = $text('category');

        return new self([
            'search' => mb_substr($text('search'), 0, 100),
            'status' => $text('status') === 'deleted' ? 'deleted' : (GameStatus::tryFrom($text('status'))?->value ?? ''),
            'source' => GameSource::tryFrom($text('source'))?->value ?? '',
            'category' => $category !== '' && GameCategory::where('name', $category)->exists() ? $category : '',
            'difficulty' => Difficulty::tryFrom($text('difficulty'))?->value ?? '',
            'rewards' => in_array($text('rewards'), ['yes', 'no'], true) ? $text('rewards') : '',
            'sort' => isset(self::SORTS[$text('sort')]) ? $text('sort') : 'title',
        ]);
    }

    /** Only the values that are in use, for links. */
    public function active(): array
    {
        return array_filter($this->values, fn (string $value, string $key) => $value !== '' && ! ($key === 'sort' && $value === 'title'), ARRAY_FILTER_USE_BOTH);
    }

    public function query(): Builder
    {
        return Game::query()->filter($this->values);
    }
}
