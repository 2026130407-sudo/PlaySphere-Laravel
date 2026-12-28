<?php

namespace App\Models;

use App\Enums\NotificationType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A message for one administrator about one article. */
class AdminNotification extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['admin_id', 'article_id', 'type', 'message'];

    protected function casts(): array
    {
        return ['type' => NotificationType::class, 'read_at' => 'datetime'];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    /** Empty while the article is in the bin. */
    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function markAsRead(): void
    {
        if (! $this->read_at) {
            $this->forceFill(['read_at' => now()])->save();
        }
    }
}
