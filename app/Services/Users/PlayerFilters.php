<?php

namespace App\Services\Users;

use App\Models\Player;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** The search, filters and order of the list of users. */
class PlayerFilters
{
    /** Value in the address: text, column, direction. */
    public const SORTS = [
        'newest' => ['Newest registration', 'users.created_at', 'desc'],
        'oldest' => ['Oldest registration', 'users.created_at', 'asc'],
        'xp' => ['Most XP', 'user_progress.xp', 'desc'],
        'xp-low' => ['Least XP', 'user_progress.xp', 'asc'],
        'points' => ['Most points', 'user_progress.points', 'desc'],
        'points-low' => ['Fewest points', 'user_progress.points', 'asc'],
        'name' => ['Player name', 'users.username', 'asc'],
    ];

    /** Every account of the website is a player. Administrators are kept separately and are not listed here. */
    public const ROLES = ['player' => 'Player'];

    public const STATUSES = ['active' => 'Active', 'blocked' => 'Blocked'];

    private function __construct(public readonly array $values) {}

    /** Reads the values from the address. Anything unusable is ignored. */
    public static function fromRequest(Request $request): self
    {
        $text = fn (string $key) => is_string($request->query($key)) ? trim($request->query($key)) : '';
        $one = fn (string $key, array $known) => isset($known[$text($key)]) ? $text($key) : '';

        return new self([
            'search' => mb_substr($text('search'), 0, 100),
            'role' => $one('role', self::ROLES),
            'status' => $one('status', self::STATUSES),
            'sort' => $one('sort', self::SORTS) ?: 'newest',
        ]);
    }

    /** Only the values that are in use, for links. */
    public function active(): array
    {
        return array_filter($this->values, fn (string $value, string $key) => $value !== '' && ! ($key === 'sort' && $value === 'newest'), ARRAY_FILTER_USE_BOTH);
    }

    /** Only the columns that the list shows; the password is never read. */
    public function query(): Builder
    {
        ['search' => $search, 'status' => $status, 'sort' => $sort] = $this->values;
        // % and _ are ordinary characters here, not wildcards
        $like = '%'.addcslashes($search, '%_\\').'%';
        [, $column, $direction] = self::SORTS[$sort];

        return Player::query()
            ->leftJoin('user_progress', 'user_progress.user_id', '=', 'users.id')
            ->select(['users.id', 'users.username', 'users.email', 'users.is_active', 'users.created_at', 'user_progress.xp', 'user_progress.points', 'user_progress.level'])
            ->withCount('completions')
            ->when($search !== '', fn (Builder $query) => $query->whereAny(['users.username', 'users.email'], 'like', $like))
            ->when($status !== '', fn (Builder $query) => $query->where('users.is_active', $status === 'active'))
            ->orderBy($column, $direction)->orderBy('users.id', $direction);
    }
}
