<?php

namespace App\Models;

use App\Enums\ArticleStatus;
use App\Enums\SubmissionAction;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A wellness article. "body" is a list of blocks:
 * ['type' => 'paragraph|heading|list|tip', 'items' => [text, ...]]
 */
class Article extends Model
{
    use HasFactory, SoftDeletes;

    // author, status, publication and review are only set explicitly
    protected $fillable = ['category_id', 'slug', 'title', 'intro', 'body'];

    protected function casts(): array
    {
        return ['body' => 'array', 'status' => ArticleStatus::class, 'published_at' => 'datetime', 'submitted_at' => 'datetime', 'reviewed_at' => 'datetime'];
    }

    /** Search text, category, status and author; empty values are skipped and the others are combined. */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        // % and _ are ordinary characters here, not wildcards
        $like = '%'.addcslashes($filters['search'], '%_\\').'%';

        $query
            ->when($filters['search'] !== '', fn (Builder $q) => $q->whereAny(['title', 'intro'], 'like', $like))
            ->when($filters['category'] !== '', fn (Builder $q) => $q->where('category_id', $filters['category']))
            ->when($filters['status'] !== '', fn (Builder $q) => $q->where('status', $filters['status']))
            ->when($filters['author'] === 'none', fn (Builder $q) => $q->whereNull('admin_id'))
            ->when(ctype_digit($filters['author']), fn (Builder $q) => $q->where('admin_id', $filters['author']));
    }

    /** What this administrator may read: everything, or published articles, their own, and submitted ones for a Moderator. */
    #[Scope]
    protected function visibleTo(Builder $query, Admin $admin): void
    {
        $query->unless($admin->can('edit-all-articles'), fn (Builder $q) => $q->where(fn (Builder $any) => $any
            ->where('status', ArticleStatus::Published)
            ->orWhere('admin_id', $admin->id)
            ->when($admin->can('view-submissions'), fn (Builder $v) => $v->orWhere('status', '!=', ArticleStatus::Draft))));
    }

    /** What the figures and reports of this administrator count: everything, all but drafts for a Moderator, or their own. */
    #[Scope]
    protected function countedFor(Builder $query, Admin $admin): void
    {
        $query->unless($admin->can('edit-all-articles'), fn (Builder $q) => $admin->can('view-submissions')
            ? $q->where('status', '!=', ArticleStatus::Draft)
            : $q->where('admin_id', $admin->id));
    }

    /** The submission a reviewer is looking at. */
    public function latestSubmissionId(): ?int
    {
        return $this->histories()->whereIn('action', SubmissionAction::SUBMISSIONS)->max('id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ArticleCategory::class, 'category_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'submitted_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'reviewed_by');
    }

    /** Every submission and review, oldest first. */
    public function histories(): HasMany
    {
        return $this->hasMany(ArticleSubmissionHistory::class)->orderBy('id');
    }

    public function sources(): HasMany
    {
        return $this->hasMany(ArticleSource::class)->orderBy('position');
    }
}
