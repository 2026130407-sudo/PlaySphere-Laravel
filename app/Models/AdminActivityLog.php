<?php

namespace App\Models;

use App\Enums\ActivityAction;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** One action of one administrator. Entries are written by App\Services\ActivityLogger and never change. */
class AdminActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['admin_id', 'action', 'subject_type', 'subject_id', 'subject_code', 'description'];

    /** The program itself cannot change or delete an entry either. */
    protected static function booted(): void
    {
        $refuse = fn () => throw new LogicException('Activity log entries cannot be changed or deleted.');
        static::updating($refuse);
        static::deleting($refuse);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    /** Only the entries this administrator may read: every entry, or only their own. */
    #[Scope]
    protected function visibleTo(Builder $query, Admin $admin): void
    {
        $query->when($admin->cannot('view-all-logs'), fn (Builder $q) => $q->where('admin_id', $admin->id));
    }

    public function actionLabel(): string
    {
        return ActivityAction::tryFrom($this->action)?->label() ?? $this->action;
    }

    /** The affected record, for example "Article #5". */
    public function subjectLabel(): string
    {
        $type = ['admin' => 'Account', 'article' => 'Article', 'article_category' => 'Category', 'game_category' => 'Game category', 'game_provider' => 'Game website'][$this->subject_type] ?? $this->subject_type;

        if ($this->subject_code) {
            return 'Game '.$this->subject_code;
        }

        return $this->subject_id ? $type.' #'.$this->subject_id : ($this->subject_type === 'report' ? 'Report' : 'Article list');
    }
}
