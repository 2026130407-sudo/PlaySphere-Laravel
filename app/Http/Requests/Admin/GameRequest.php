<?php

namespace App\Http\Requests\Admin;

use App\Enums\Difficulty;
use App\Enums\GameSource;
use App\Models\Game;
use App\Models\GameCategory;
use App\Services\Games\GameAddress;
use App\Services\Games\GameImages;
use App\Services\Games\PackageCheck;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Number;
use Illuminate\Validation\Rule;

/** The game form, for new and for existing games. The source is chosen once and never changes. */
class GameRequest extends FormRequest
{
    public const MAX_TAGS = 10;

    public function authorize(): bool
    {
        $game = $this->route('game');

        return $game ? $this->user()->can('update', $game) : $this->user()->can('create', Game::class);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('tags'))) {
            $tags = array_unique(array_filter(array_map(fn (string $tag) => mb_strtolower(trim($tag)), explode(',', $this->input('tags')))));
            $this->merge(['tags' => implode(', ', $tags) ?: null]);
        }
    }

    public function rules(): array
    {
        $game = $this->route('game');
        $source = $this->source();
        $external = $source === GameSource::External;

        return [
            'title' => ['required', 'string', 'min:2', 'max:60'],
            'category' => ['required', 'string', Rule::exists(GameCategory::class, 'name')],
            'difficulty' => ['required', Rule::enum(Difficulty::class)],
            'duration' => ['required', 'string', 'regex:/^[1-9]\d{0,2}(-[1-9]\d{0,2}|\+)?$/', $this->isRange(...)],
            'description' => ['required', 'string', 'min:10', 'max:255'],
            'full_description' => ['nullable', 'string', 'max:5000'],
            'controls' => ['required', 'string', 'max:1000'],
            'tags' => ['nullable', 'string', 'max:255', 'regex:/^[\pL\pN][\pL\pN \-]{0,23}(, [\pL\pN][\pL\pN \-]{0,23}){0,'.(self::MAX_TAGS - 1).'}$/u'],
            // an existing game keeps its cover when no other one is chosen
            'cover' => $game ? GameImages::RULES : ['required', ...GameImages::RULES],
            'picture' => GameImages::RULES,
            'remove_picture' => ['nullable', 'boolean'],
            'source' => $game ? ['prohibited'] : ['required', Rule::in([GameSource::Upload->value, GameSource::External->value])],
            'package' => ! $game && $source === GameSource::Upload ? self::packageRules() : ['prohibited'],
            'external_url' => $external ? ['bail', 'required', 'string', $this->isApproved(...)] : ['prohibited'],
            'embed_title' => $external ? ['nullable', 'string', 'max:100'] : ['prohibited'],
            // these have their own buttons
            'status' => ['prohibited'], 'earns_rewards' => ['prohibited'],
        ];
    }

    /** The content is checked later by PackageCheck; the ending alone proves nothing. */
    public static function packageRules(): array
    {
        return ['bail', 'required', 'file', 'extensions:zip', 'max:'.intdiv(PackageCheck::maxBytes(), 1024)];
    }

    public static function packageMessages(): array
    {
        return [
            'package.required' => 'Choose the ZIP file of the game.',
            'package.extensions' => 'Choose a file that ends with .zip.',
            'package.prohibited' => 'A ZIP file only belongs to the source “HTML5 ZIP file”.',
            'package.*' => 'The ZIP file was not received completely. It may have at most '.Number::fileSize(PackageCheck::maxBytes()).'.',
        ];
    }

    public function messages(): array
    {
        return self::packageMessages() + [
            'category.exists' => 'This category no longer exists. Choose another one.',
            'category.required' => 'Choose a category.',
            'difficulty.*' => 'Choose easy, medium or hard.',
            'duration.*' => 'Write the minutes as a number such as 10, a range such as 5-15, or 5+ for “5 or more”.',
            'description.max' => 'The short description may have at most 255 characters.',
            'tags.regex' => 'Write at most '.self::MAX_TAGS.' tags with a comma between them. A tag has up to 24 letters, numbers, spaces or hyphens.',
            'cover.required' => 'Choose a cover picture.',
            ...collect(['cover', 'picture'])->flatMap(fn (string $kind) => [
                "$kind.max" => 'The picture is larger than 4 MB. Choose a smaller one.',
                "$kind.dimensions" => 'The picture must be between 400 × 240 and 4000 × 4000 pixels.',
                "$kind.*" => 'Choose a picture in the format JPG, PNG or WebP.',
            ])->all(),
            'source.required' => 'Choose where the game comes from.',
            'source.in' => 'Choose an HTML5 ZIP file or an external address. The built-in games are already in the library.',
            'source.prohibited' => 'The source of a game cannot be changed.',
            'external_url.required' => 'Write the address of the game.',
            'external_url.prohibited' => 'An address only belongs to the source “External address”.',
            'status.prohibited' => 'The status changes with the buttons on the page of the game.',
            'earns_rewards.prohibited' => 'Rewards are set on the page of the game.',
        ];
    }

    public function attributes(): array
    {
        return ['description' => 'short description', 'controls' => 'instructions'];
    }

    public function source(): ?GameSource
    {
        return $this->route('game')?->source ?? (is_string($this->input('source')) ? GameSource::tryFrom($this->input('source')) : null);
    }

    /** The values for GameManager, without the pictures. */
    public function details(): array
    {
        $in = $this->safe()->only(['title', 'category', 'difficulty', 'duration', 'description', 'full_description', 'controls', 'tags']);
        $in['duration'] .= ' min';

        return $in + ['full_description' => null, 'tags' => null];
    }

    /** @return array<string, UploadedFile> */
    public function pictures(): array
    {
        return array_filter(['cover' => $this->file('cover'), 'picture' => $this->file('picture')]);
    }

    private function isRange(string $attribute, mixed $value, Closure $fail): void
    {
        $part = explode('-', $value);

        if (count($part) === 2 && (int) $part[0] >= (int) $part[1]) {
            $fail('The first number of the range must be the smaller one.');
        }
    }

    private function isApproved(string $attribute, mixed $value, Closure $fail): void
    {
        if ($problem = GameAddress::check($value)[1]) {
            $fail($problem);
        }
    }
}
