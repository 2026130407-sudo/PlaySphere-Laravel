<?php

namespace App\Models;

use App\Enums\VersionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One uploaded ZIP file of a game. Its files are never changed: a correction is a new version. */
class GameVersion extends Model
{
    // written only by App\Services\Games\GameVersions
    protected $guarded = [];

    protected function casts(): array
    {
        return ['status' => VersionStatus::class, 'summary' => 'array', 'problems' => 'array', 'checked_at' => 'datetime'];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Game::class, 'game', 'code')->withTrashed();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'uploaded_by');
    }
}
