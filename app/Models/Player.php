<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/** A player of the PlaySphere website. Separate from the administrators. */
class Player extends Authenticatable
{
    use Notifiable;

    protected $table = 'users';

    protected $dateFormat = 'Y-m-d H:i:s.v';

    // public_id and is_active are left out on purpose: they are only set explicitly
    protected $fillable = ['username', 'email', 'password'];

    protected $hidden = ['password'];

    // players have no "keep me logged in"
    protected $rememberTokenName = '';

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean', 'last_login_at' => 'datetime'];
    }

    public function profile(): HasOne
    {
        return $this->hasOne(PlayerProfile::class, 'user_id');
    }

    public function progress(): HasOne
    {
        return $this->hasOne(PlayerProgress::class, 'user_id');
    }

    public function avatars(): HasMany
    {
        return $this->hasMany(AvatarSelection::class, 'user_id');
    }

    public function currentAvatar(): HasOne
    {
        return $this->hasOne(AvatarSelection::class, 'user_id')->where('is_active', true);
    }

    public function plays(): HasMany
    {
        return $this->hasMany(GamePlay::class, 'user_id');
    }

    public function completions(): HasMany
    {
        return $this->hasMany(GameCompletion::class, 'user_id');
    }

    public function rewards(): HasMany
    {
        return $this->hasMany(Reward::class, 'user_id');
    }

    public function moods(): HasMany
    {
        return $this->hasMany(MoodEntry::class, 'user_id');
    }

    public function saves(): HasMany
    {
        return $this->hasMany(GameSave::class, 'user_id');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(CommunityPost::class, 'user_id');
    }
}
