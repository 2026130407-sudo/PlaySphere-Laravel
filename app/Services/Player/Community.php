<?php

namespace App\Services\Player;

use App\Exceptions\ApiException;
use App\Models\CommunityComment;
use App\Models\CommunityPost;
use App\Models\Player;
use App\Support\Clean;
use App\Support\Clock;
use App\Support\Limits;
use Illuminate\Support\Facades\DB;

/** Posts, comments and likes. Other people never see an e-mail address or an account number. */
class Community
{
    private const LATEST = 50;

    public function __construct(private Progress $progress, private PlayerState $state) {}

    public function posts(?Player $me): array
    {
        $active = fn ($query) => $query->whereRelation('player', 'is_active', true);

        return $active(CommunityPost::query())
            ->with(['player.profile', 'player.progress', 'player.currentAvatar', 'comments' => fn ($q) => $active($q)->latest('id')->limit(200), 'comments.player.profile'])
            ->withCount('likes')->withExists(['likes as liked' => fn ($q) => $q->where('user_id', $me?->id)])
            ->latest('id')->limit(self::LATEST)->get()
            ->map(fn (CommunityPost $post) => [
                'id' => $post->id, 'text' => $post->body, 'ts' => $post->created_at->getTimestampMs(), 'edited' => $post->edited_at !== null,
                'likes' => $post->likes_count, 'liked' => $post->liked, 'mine' => $post->user_id === $me?->id,
                'comments' => $post->comments->reverse()->values()->map(fn (CommunityComment $comment) => [
                    'id' => $comment->id, 'text' => $comment->body, 'name' => $this->name($comment->player), 'mine' => $comment->user_id === $me?->id,
                ])->all(),
            ] + $this->author($post->player))->all();
    }

    private function name(Player $player): string
    {
        return $player->profile->show_community ? $player->username : 'Anonymous Voyager';
    }

    /** The level others see counts only XP from the server, never progress imported from a browser. */
    private function author(Player $player): array
    {
        return $player->profile->show_community
            ? ['name' => $player->username, 'hero' => $player->currentAvatar->hero ?? config('playsphere.avatar.default'), 'level' => 1 + intdiv($player->progress->ranked_xp, config('playsphere.level_xp'))]
            : ['name' => $this->name($player), 'hero' => null, 'level' => null];
    }

    public function post(Player $player, mixed $text): array
    {
        $body = $this->text($text, 500, 'post');
        Limits::check('post:'.$player->id, 10, 600, 'You are posting very quickly. Please wait a few minutes.');

        return $this->progress->change($player, function (int $id) use ($body) {
            DB::table('community_posts')->insert(['user_id' => $id, 'body' => $body, 'created_at' => Clock::stamp()]);
            $this->progress->markDay($id, 'social');

            return ['first' => $this->progress->reward($id, 'post:'.Clock::today(), 'post', 'First community post of the day', config('playsphere.post_xp'), 0)];
        });
    }

    /** Editing gives no XP, and the post shows that it was edited. */
    public function edit(Player $player, mixed $id, mixed $text): void
    {
        $post = $this->own(CommunityPost::class, $player, $id, 'edit');
        $body = $this->text($text, 500, 'post');
        Limits::check('edit:'.$player->id, 30, 600, 'You are editing very quickly. Please wait a few minutes.');

        if ($post->body !== $body) {
            $post->update(['body' => $body, 'edited_at' => now()]);
        }
    }

    public function comment(Player $player, mixed $post, mixed $text): void
    {
        $body = $this->text($text, 200, 'comment');
        Limits::check('comment:'.$player->id, 30, 600, 'You are commenting very quickly. Please wait a few minutes.');

        DB::transaction(function () use ($player, $post, $body) {
            $this->existing($post);
            DB::table('community_comments')->insert(['post_id' => $post, 'user_id' => $player->id, 'body' => $body, 'created_at' => Clock::stamp()]);
        });
    }

    public function like(Player $player, mixed $post, bool $on): array
    {
        return $this->progress->change($player, function (int $id) use ($post, $on) {
            $this->existing($post);

            if ($on) {
                DB::table('community_likes')->insertOrIgnore(['post_id' => $post, 'user_id' => $id, 'created_at' => Clock::stamp()]);
                $this->progress->markDay($id, 'social');
            } else {
                DB::table('community_likes')->where('post_id', $post)->where('user_id', $id)->delete();
            }

            return [];
        });
    }

    /** @param class-string<CommunityPost|CommunityComment> $type */
    public function delete(Player $player, string $type, mixed $id): array
    {
        $this->own($type, $player, $id, 'delete')->delete();

        return ['state' => $this->state->for($player)];
    }

    /** The owner is part of the search: somebody else's content is simply "not found". */
    private function own(string $type, Player $player, mixed $id, string $what): CommunityPost|CommunityComment
    {
        return $type::where('user_id', $player->id)->find(is_int($id) ? $id : 0)
            ?? throw new ApiException('not_found', "You can only $what your own content.", 404);
    }

    private function existing(mixed $post): void
    {
        if (! is_int($post) || ! DB::table('community_posts')->where('id', $post)->sharedLock()->exists()) {
            throw new ApiException('not_found', 'This post no longer exists.', 404);
        }
    }

    private function text(mixed $text, int $max, string $what): string
    {
        $text = is_string($text) ? trim($text) : '';

        if (mb_strlen($text) > $max) {
            throw new ApiException('invalid', "A $what can have at most $max characters.");
        }

        $text = Clean::text($text, $max, $what === 'post');

        return $text !== '' ? $text : throw new ApiException('invalid', "Write something before you $what.");
    }
}
