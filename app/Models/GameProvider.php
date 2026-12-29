<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A website whose games may be shown inside PlaySphere. */
class GameProvider extends Model
{
    protected $fillable = ['name', 'domain', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function games(): HasMany
    {
        return $this->hasMany(Game::class, 'provider_id');
    }
}
