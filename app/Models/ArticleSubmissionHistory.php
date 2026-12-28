<?php

namespace App\Models;

use App\Enums\SubmissionAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** One submission or review of an article. Written by App\Services\ArticleWorkflow and never changed. */
class ArticleSubmissionHistory extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['admin_id', 'action', 'note'];

    protected static function booted(): void
    {
        $refuse = fn () => throw new LogicException('The submission history cannot be changed or deleted.');
        static::updating($refuse);
        static::deleting($refuse);
    }

    protected function casts(): array
    {
        return ['action' => SubmissionAction::class];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    /** Who submitted or reviewed. */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }
}
