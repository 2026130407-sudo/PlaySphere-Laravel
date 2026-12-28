<?php

namespace Tests\Feature\Player;

use App\Models\GameCompletion;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tests\PlayerTestCase;

class GameRewardTest extends PlayerTestCase
{
    public function test_a_finished_game_gives_xp_and_points_once_a_day(): void
    {
        $this->as($player = $this->player());
        $answer = $this->finish('2048')->assertOk()->assertJson(['result' => 'reward']);
        $this->assertSame([150, 75], [$answer->json('state.totals.xp'), $answer->json('state.totals.points')]);

        $this->travel(2)->minutes();
        $this->finish('2048')->assertJson(['result' => 'repeat']);
        $this->assertSame([150, 75], [$this->progress($player)->xp, $this->progress($player)->points]);
        $this->assertSame(2, $answer = GameCompletion::count());

        $this->travel(1)->days();
        $this->finish('2048')->assertJson(['result' => 'reward']);
        $this->assertSame(300, $this->progress($player)->xp);
        $this->assertBalanced($player);
        $this->assertDatabaseHas('reward_transactions', ['user_id' => $player->id, 'game' => '2048', 'kind' => 'game', 'source' => 'server', 'xp' => 150, 'points' => 75]);
    }

    public function test_every_connected_game_can_be_rewarded_at_both_ends_of_its_limits(): void
    {
        $games = DB::table('games')->where('earns_rewards', true)->orderBy('position')->get();
        $this->assertCount(23, $games);
        $day = 0;

        foreach ($games->chunk(6) as $part) {
            $this->as($this->player('Player'.++$day));

            foreach ($part as $i => $game) {
                $this->finish($game->code, $i % 2 ? $game->min_score : $game->max_score)->assertJson(['result' => 'reward']);
            }
        }
    }

    public function test_no_more_than_six_rewards_a_day(): void
    {
        $this->as($player = $this->player());
        $games = DB::table('games')->where('earns_rewards', true)->limit(8)->pluck('code');

        foreach ($games as $i => $game) {
            $this->finish($game)->assertJson(['result' => $i < 6 ? 'reward' : 'cap']);
        }

        $this->assertSame([900, 450], [$this->progress($player)->xp, $this->progress($player)->points]);
        $this->assertSame(8, GameCompletion::count());
        $this->assertBalanced($player);
    }

    public function test_the_day_changes_at_midnight_in_malaysia(): void
    {
        $this->as($player = $this->player());
        $this->travelTo(now('Asia/Kuala_Lumpur')->setTime(23, 55)->utc());
        $this->finish('2048')->assertJson(['result' => 'reward']);
        $day = now('Asia/Kuala_Lumpur')->format('Y-m-d');
        $this->travel(10)->minutes();
        $this->finish('2048')->assertJson(['result' => 'reward']);
        $this->assertSame([$day, now('Asia/Kuala_Lumpur')->format('Y-m-d')], DB::table('reward_transactions')->where('user_id', $player->id)->orderBy('id')->pluck('day')->all());
    }

    public function test_snaker_never_gives_rewards(): void
    {
        $this->as($player = $this->player());
        $this->assertSame(['snaker-io'], DB::table('games')->where('earns_rewards', false)->pluck('code')->all());
        $this->finish('snaker-io')->assertStatus(409)->assertJson(['error' => 'no_reward']);
        $this->assertSame([0, 0], [$this->progress($player)->xp, GameCompletion::count()]);
        // opening it is still part of the history
        $this->assertDatabaseHas('game_plays', ['user_id' => $player->id, 'game' => 'snaker-io', 'counted' => 1]);
    }

    public function test_results_that_cannot_be_real_are_refused_and_logged(): void
    {
        $this->as($player = $this->player());
        $log = Log::spy();
        $log->shouldReceive('channel')->with('rewards')->andReturnSelf();
        $game = DB::table('games')->where('code', '2048')->first();
        $this->finish('2048', $game->max_score + 1)->assertOk()->assertJson(['result' => 'implausible']);
        $this->finish('2048', $game->min_score - 1)->assertJson(['result' => 'implausible']);
        $this->finish('2048', wait: 7)->assertJson(['result' => 'early']);
        $log->shouldHaveReceived('warning')->times(3);
        $this->assertSame([0, 0], [$this->progress($player)->xp, GameCompletion::count()]);
    }

    public function test_the_same_result_is_never_counted_twice(): void
    {
        $this->as($player = $this->player());
        $token = $this->api('game/open', ['game' => 'match-it-up'])->json('play');
        $this->travel(40)->seconds();
        $score = DB::table('games')->where('code', 'match-it-up')->value('min_score');
        $send = fn (int $event) => $this->api('game/complete', ['game' => 'match-it-up', 'play' => $token, 'event' => $event, 'score' => $score]);
        $send(1)->assertJson(['result' => 'reward']);
        $send(1)->assertJson(['result' => 'duplicate', 'was' => 'reward']);
        $send(2)->assertJson(['result' => 'soon', 'same' => true]);
        $this->travel(30)->seconds();
        $send(2)->assertJson(['result' => 'soon', 'same' => false]);
        $this->travel(31)->seconds();
        $send(2)->assertJson(['result' => 'repeat']);
        $this->assertSame([150, 2], [$this->progress($player)->xp, GameCompletion::count()]);
    }

    public function test_a_ticket_works_only_for_its_player_and_its_game(): void
    {
        $this->as($this->player('Owner'));
        $token = $this->api('game/open', ['game' => '2048'])->json('play');
        $this->travel(30)->seconds();
        $try = fn (array $changes) => $this->api('game/complete', $changes + ['game' => '2048', 'play' => $token, 'event' => 1, 'score' => 20000]);
        $try(['game' => 'match-it-up'])->assertStatus(409)->assertJson(['error' => 'unknown_play']);
        $try(['play' => str_repeat('A', 22)])->assertStatus(409);

        foreach ([['play' => 'x'], ['play' => null], ['event' => 0], ['event' => '1'], ['score' => -5], ['score' => 'high'], ['score' => null]] as $bad) {
            $try($bad)->assertStatus($bad === ['score' => null] ? 200 : 422);
        }
        $try(['game' => '../2048'])->assertNotFound()->assertJson(['error' => 'unknown_game']);

        $this->as($thief = $this->player('Thief'));
        $try([])->assertStatus(409);
        $this->assertSame(0, $this->progress($thief)->xp);
    }

    public function test_a_game_opened_more_than_a_day_ago_has_to_be_restarted(): void
    {
        $this->as($this->player());
        $this->finish('2048', wait: 86401)->assertStatus(409)->assertJson(['error' => 'unknown_play']);
    }

    public function test_reopening_a_game_at_once_is_not_another_start(): void
    {
        $this->as($this->player());
        $open = fn (string $game) => $this->api('game/open', ['game' => $game])->assertOk();
        $open('2048');
        $open('2048');
        $open('match-it-up');
        $this->travel(121)->seconds();
        $open('match-it-up');
        $this->assertSame([1, 0, 1, 1], DB::table('game_plays')->orderBy('id')->pluck('counted')->all());
        $this->assertSame(3, $this->getJson('/api/state')->json('state.totals.opened'));
        $this->api('game/open', ['game' => 'nothing'])->assertNotFound();
    }

    public function test_the_database_itself_refuses_a_second_reward(): void
    {
        $player = $this->player();
        $row = ['user_id' => $player->id, 'ref' => 'game:2048:2026-12-29', 'kind' => 'game', 'game' => '2048', 'label' => 'x', 'xp' => 150, 'points' => 75, 'day' => '2026-12-29', 'created_at' => now()];
        DB::table('reward_transactions')->insert($row);
        $this->assertThrows(fn () => DB::table('reward_transactions')->insert($row), UniqueConstraintViolationException::class);
        $this->assertThrows(fn () => DB::table('reward_transactions')->insert(['ref' => 'game:2048:x', 'points' => -5] + $row), QueryException::class);
        $this->assertThrows(fn () => DB::table('user_progress')->where('user_id', $player->id)->update(['points' => -1]), QueryException::class);
    }
}
