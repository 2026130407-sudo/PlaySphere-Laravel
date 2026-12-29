<?php

namespace App\Models;

use App\Enums\Difficulty;
use App\Enums\GameSource;
use App\Enums\GameStatus;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A game of the library: built-in, uploaded as a ZIP file, or shown from an approved website. */
class Game extends Model
{
    use SoftDeletes;

    protected $primaryKey = 'code';

    protected $keyType = 'string';

    public $incrementing = false;

    // everything else (code, source, status, version, rewards) is only set explicitly by App\Services\Games\GameManager
    protected $fillable = ['title', 'category', 'difficulty', 'duration', 'description', 'full_description', 'controls', 'tags'];

    protected function casts(): array
    {
        return [
            'source' => GameSource::class, 'status' => GameStatus::class, 'difficulty' => Difficulty::class,
            'earns_rewards' => 'boolean', 'completion_verified' => 'boolean', 'published_at' => 'datetime', 'embed_checked_at' => 'datetime',
        ];
    }

    /** Filters from App\Services\Games\GameFilters; empty values are skipped and the others are combined. */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        $text = $filters['search'];
        // % and _ are ordinary characters here, not wildcards
        $like = '%'.addcslashes($text, '%_\\').'%';
        $sources = array_filter(GameSource::cases(), fn (GameSource $source) => stripos($source->label(), $text) !== false);

        $query
            ->when($text !== '', fn (Builder $q) => $q->where(fn (Builder $any) => $any
                ->whereAny(['title', 'description', 'full_description', 'category', 'tags'], 'like', $like)
                ->orWhereIn('source', $sources)))
            ->when($filters['status'] === 'deleted', fn (Builder $q) => $q->onlyTrashed(), fn (Builder $q) => $q->when($filters['status'] !== '', fn (Builder $s) => $s->where('status', $filters['status'])))
            ->when($filters['source'] !== '', fn (Builder $q) => $q->where('source', $filters['source']))
            ->when($filters['category'] !== '', fn (Builder $q) => $q->where('category', $filters['category']))
            ->when($filters['difficulty'] !== '', fn (Builder $q) => $q->where('difficulty', $filters['difficulty']))
            ->when($filters['rewards'] !== '', fn (Builder $q) => $q->where('earns_rewards', $filters['rewards'] === 'yes'));

        match ($filters['sort']) {
            'newest' => $query->orderByDesc('created_at')->orderByDesc('position'),
            'oldest' => $query->orderBy('created_at')->orderBy('position'),
            default => $query->orderBy('title')->orderBy('code'),
        };
    }

    public function versions(): HasMany
    {
        return $this->hasMany(GameVersion::class, 'game')->orderByDesc('number');
    }

    public function activeVersion(): BelongsTo
    {
        return $this->belongsTo(GameVersion::class, 'active_version_id');
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(GameProvider::class, 'provider_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'updated_by');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'published_by');
    }
}
