<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArticleSource extends Model
{
    protected $fillable = ['title', 'url', 'position'];

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}
