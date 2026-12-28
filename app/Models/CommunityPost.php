<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/** A post in the community. */
class CommunityPost extends PlayerRecord
{
    protected $table = 'community_posts';

    protected function casts(): array
    {
        return ['created_at' => 'datetime', 'edited_at' => 'datetime'];
    }

    public function comments(): HasMany
    {
        return $this->hasMany(CommunityComment::class, 'post_id');
    }

    public function likes(): HasMany
    {
        return $this->hasMany(CommunityLike::class, 'post_id');
    }
}
