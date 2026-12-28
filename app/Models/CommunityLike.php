<?php

namespace App\Models;

/** A like of a post, at most one per player. */
class CommunityLike extends PlayerRecord
{
    protected $table = 'community_likes';
}
