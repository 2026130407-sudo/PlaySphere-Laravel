<?php

namespace Tests\Feature\Player;

use App\Support\Clock;
use Illuminate\Support\Facades\DB;
use Tests\PlayerTestCase;

class CommunityTest extends PlayerTestCase
{
    public function test_a_player_can_write_read_edit_and_delete_a_post(): void
    {
        $this->as($player = $this->player('Luna'));
        $answer = $this->api('community/post', ['text' => "  First line\nSecond line  "])->assertOk()->assertJson(['first' => true]);
        $post = $answer->json('posts.0');
        $this->assertSame(["First line\nSecond line", 'Luna', 1, 0, true, false], [$post['text'], $post['name'], $post['level'], $post['likes'], $post['mine'], $post['edited']]);
        $this->assertSame(30, $this->progress($player)->xp);

        $this->api('community/post', ['text' => 'Again'])->assertJson(['first' => false]);
        $this->assertSame(30, $this->progress($player)->xp, 'only the first post of a day gives XP');

        $answer = $this->api('community/editPost', ['id' => $post['id'], 'text' => 'Corrected'])->assertOk();
        $this->assertSame(['Corrected', true], [$answer->json('posts.1.text'), $answer->json('posts.1.edited')]);
        $this->assertSame(30, $this->progress($player)->xp, 'editing gives nothing');

        $this->api('community/deletePost', ['id' => $post['id']])->assertOk()->assertJsonCount(1, 'posts');
        $this->assertSame(30, $this->progress($player)->xp);
    }

    public function test_nobody_can_change_what_belongs_to_somebody_else(): void
    {
        $this->as($this->player('Owner'));
        $post = $this->api('community/post', ['text' => 'Mine'])->json('posts.0.id');
        $comment = $this->api('community/comment', ['post' => $post, 'text' => 'My comment'])->json('posts.0.comments.0.id');

        $this->as($this->player('Other'));
        $this->api('community/editPost', ['id' => $post, 'text' => 'Taken over'])->assertNotFound()->assertJson(['error' => 'not_found']);
        $this->api('community/deletePost', ['id' => $post])->assertNotFound();
        $this->api('community/deleteComment', ['id' => $comment])->assertNotFound();
        $list = $this->getJson('/api/community/list')->json('posts');
        $this->assertSame(['Mine', false, false], [$list[0]['text'], $list[0]['mine'], $list[0]['comments'][0]['mine']]);
        $this->assertDatabaseHas('community_posts', ['id' => $post, 'body' => 'Mine']);
    }

    public function test_likes_count_once_per_player_and_can_be_taken_back(): void
    {
        $this->as($this->player('Owner'));
        $post = $this->api('community/post', ['text' => 'Hello'])->json('posts.0.id');
        $this->as($this->player('Fan'));
        $this->api('community/like', ['post' => $post, 'on' => true])->assertJsonPath('posts.0.likes', 1)->assertJsonPath('posts.0.liked', true);
        $this->api('community/like', ['post' => $post, 'on' => true])->assertJsonPath('posts.0.likes', 1);
        $this->api('community/like', ['post' => $post, 'on' => false])->assertJsonPath('posts.0.likes', 0);
        $this->api('community/like', ['post' => 999999, 'on' => true])->assertNotFound();
    }

    public function test_texts_have_limits_and_stay_text(): void
    {
        $this->as($this->player());

        foreach (['', '   ', null, ['x'], str_repeat('a', 501)] as $bad) {
            $this->api('community/post', ['text' => $bad])->assertStatus(422);
        }
        $post = $this->api('community/post', ['text' => '<img src=x onerror=alert(1)>'])->assertOk()->json('posts.0');
        $this->assertSame('<img src=x onerror=alert(1)>', $post['text']);
        $this->api('community/comment', ['post' => $post['id'], 'text' => str_repeat('a', 201)])->assertStatus(422);
        $this->api('community/comment', ['post' => 999999, 'text' => 'Hi'])->assertNotFound();
        $this->api('community/editPost', ['id' => $post['id'], 'text' => ''])->assertStatus(422);
        $this->api('community/editPost', ['id' => (string) $post['id'], 'text' => 'Hi'])->assertNotFound();
        $this->assertSame(0, DB::table('community_comments')->count());
    }

    public function test_posting_very_quickly_is_stopped(): void
    {
        $this->as($this->player());

        for ($i = 0; $i < 10; $i++) {
            $this->api('community/post', ['text' => "Post $i"])->assertOk();
        }
        $this->api('community/post', ['text' => 'Too much'])->assertStatus(429);
        $this->travel(601)->seconds();
        $this->api('community/post', ['text' => 'Fine again'])->assertOk();
    }

    public function test_a_private_player_is_anonymous_and_a_disabled_one_disappears(): void
    {
        $this->as($hidden = $this->player('Hidden'));
        $this->api('community/post', ['text' => 'Secret name']);
        $this->api('community/comment', ['post' => DB::table('community_posts')->value('id'), 'text' => 'Me too']);
        $this->api('prefs/save', ['set' => ['priv' => ['comm' => false]]])->assertOk();

        $this->as($this->player('Reader'));
        $answer = $this->getJson('/api/community/list')->assertOk();
        $this->assertSame(['Anonymous Voyager', null, null], [$answer->json('posts.0.name'), $answer->json('posts.0.hero'), $answer->json('posts.0.level')]);
        $this->assertSame('Anonymous Voyager', $answer->json('posts.0.comments.0.name'));
        $this->assertStringNotContainsString('Hidden', $answer->getContent());

        $hidden->forceFill(['is_active' => false])->save();
        $this->getJson('/api/community/list')->assertJsonCount(0, 'posts');
    }

    public function test_the_list_never_shows_private_data_and_needs_few_queries(): void
    {
        for ($i = 0; $i < 8; $i++) {
            $this->as($this->player("Player$i"));
            $post = $this->api('community/post', ['text' => "Post $i"])->json('posts.0.id');
            $this->api('community/comment', ['post' => $post, 'text' => 'Comment']);
        }
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        DB::enableQueryLog();
        $content = $this->getJson('/api/community/list')->assertOk()->assertJsonCount(8, 'posts')->getContent();
        $this->assertLessThanOrEqual(8, count(DB::getQueryLog()), 'the number of queries must not grow with the number of posts');
        $this->assertStringNotContainsString('@example.test', $content);
        $this->assertStringNotContainsString('user_id', $content);
    }

    public function test_the_newest_200_comments_are_shown_oldest_first(): void
    {
        $player = $this->player();
        $post = DB::table('community_posts')->insertGetId(['user_id' => $player->id, 'body' => 'Hello', 'created_at' => Clock::stamp()]);
        DB::table('community_comments')->insert(array_map(fn (int $n) => ['post_id' => $post, 'user_id' => $player->id, 'body' => "Comment $n", 'created_at' => Clock::stamp()], range(1, 203)));

        $comments = $this->getJson('/api/community/list')->assertOk()->json('posts.0.comments');
        $this->assertCount(200, $comments);
        $this->assertSame(['Comment 4', 'Comment 203'], [$comments[0]['text'], $comments[199]['text']]);
    }
}
