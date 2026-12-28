<?php

namespace Tests\Feature\Player;

use Illuminate\Support\Facades\DB;
use Tests\PlayerTestCase;

class DailyRewardTest extends PlayerTestCase
{
    private function claim(string $code)
    {
        return $this->api('quest/claim', ['id' => $code]);
    }

    public function test_no_challenge_can_be_claimed_before_its_task_is_done(): void
    {
        $this->as($player = $this->player());

        foreach (['morning', 'game1', 'variety', 'hero', 'social'] as $code) {
            $this->claim($code)->assertStatus(409)->assertJson(['error' => 'not_finished']);
        }
        $this->claim('everything')->assertNotFound();
        $this->assertSame(0, $this->progress($player)->xp);
    }

    public function test_each_challenge_opens_with_its_own_task_and_pays_once_a_day(): void
    {
        $this->as($player = $this->player());
        $steps = [
            'morning' => [100, fn () => $this->api('mood/log', ['mood' => 'Happy'])->assertOk()],
            'game1' => [150, fn () => $this->finish('2048')->assertOk()],
            'variety' => [200, fn () => $this->finish('match-it-up')->assertOk()],
            'hero' => [120, fn () => $this->api('avatar/save', ['hero' => 'nyx'])->assertOk()],
            'social' => [90, fn () => $this->api('community/post', ['text' => 'Hello'])->assertOk()],
        ];

        foreach ($steps as $code => [$xp, $task]) {
            $this->claim($code)->assertStatus(409)->assertJson(['error' => 'not_finished']);
            $task();
            $before = $this->progress($player)->xp;
            $this->claim($code)->assertOk();
            $this->assertSame($before + $xp, $this->progress($player)->xp);
            $this->claim($code)->assertStatus(409)->assertJson(['error' => 'claimed']);
        }

        $this->assertBalanced($player);
        $this->travel(1)->days();
        $this->claim('morning')->assertStatus(409)->assertJson(['error' => 'not_finished']);
        $this->api('mood/log', ['mood' => 'Tired']);
        $this->claim('morning')->assertOk();
    }

    public function test_the_same_game_twice_is_not_variety(): void
    {
        $this->as($this->player());
        $this->finish('2048');
        $this->travel(2)->minutes();
        $this->finish('2048');
        $this->claim('variety')->assertStatus(409);
    }

    public function test_only_the_first_mood_of_a_day_gives_xp(): void
    {
        $this->as($player = $this->player());
        $this->api('mood/log', ['mood' => 'Happy'])->assertOk()->assertJson(['first' => true]);
        $this->api('mood/log', ['mood' => 'Stressed'])->assertOk()->assertJson(['first' => false]);
        $this->assertSame([50, 0], [$this->progress($player)->xp, $this->progress($player)->points]);
        $this->assertSame([95, 40], DB::table('mood_entries')->orderBy('id')->pluck('score')->all());

        foreach (['Angry', '', null, ['Happy'], 5] as $bad) {
            $this->api('mood/log', ['mood' => $bad])->assertStatus(422);
        }
    }

    public function test_badges_are_paid_with_points_and_never_with_xp(): void
    {
        $this->as($player = $this->player());
        $cheap = DB::table('vault_items')->orderBy('cost')->first();
        $this->api('vault/collect', ['id' => $cheap->id])->assertStatus(409)->assertJson(['error' => 'no_points']);
        $this->give($player, 10, $cheap->cost);
        $this->api('vault/collect', ['id' => $cheap->id])->assertOk()->assertJsonPath('state.totals.points', 0)->assertJsonPath('state.totals.xp', 10);
        $this->give($player, 0, $cheap->cost);
        $this->api('vault/collect', ['id' => $cheap->id])->assertStatus(409)->assertJson(['error' => 'owned']);
        $this->api('vault/collect', ['id' => 99])->assertNotFound();
        $this->api('vault/collect', ['id' => (string) $cheap->id])->assertNotFound();
        $this->assertBalanced($player);
    }

    public function test_achievements_and_levels_come_from_real_activity(): void
    {
        $this->as($player = $this->player());
        $this->assertSame([], $this->finish('2048')->json('events'));
        $this->finish('match-it-up');
        $this->assertSame([['t' => 'ach', 'name' => 'Sharpshooter']], $this->finish('connect-four')->json('events'));
        $this->assertContains(['t' => 'ach', 'name' => 'Team Player'], $this->api('community/post', ['text' => 'Hi'])->json('events'));

        $this->give($player, 480);
        $events = $this->api('mood/log', ['mood' => 'Happy'])->json('events');
        $this->assertSame([['t' => 'level', 'level' => 2], ['t' => 'ach', 'name' => 'Speed Demon']], $events);
        $this->assertSame([], $this->api('mood/log', ['mood' => 'Happy'])->json('events'), 'nothing is unlocked twice');

        $this->give($player, 3000);
        $this->travel(1)->days();
        $this->assertContains(['t' => 'ach', 'name' => 'Champion'], $this->api('mood/log', ['mood' => 'Happy'])->json('events'));
        $this->assertNotNull(DB::table('user_achievements')->where('achievement', 'Champion')->value('unlocked_at'));
    }

    public function test_ten_games_and_five_challenges_have_their_own_achievements(): void
    {
        $this->as($this->player());

        for ($i = 0; $i < 9; $i++) {
            $this->finish('2048');
            $this->travel(2)->minutes();
        }
        $this->assertDatabaseMissing('user_achievements', ['achievement' => 'Game Master']);
        $this->finish('2048');
        $this->assertDatabaseHas('user_achievements', ['achievement' => 'Game Master']);

        for ($day = 0; $day < 5; $day++) {
            $this->assertSame($day === 5 ? 1 : 0, DB::table('user_achievements')->where('achievement', 'Guardian')->count());
            $this->api('mood/log', ['mood' => 'Happy']);
            $this->claim('morning')->assertOk();
            $this->travel(1)->days();
        }
        $this->assertDatabaseHas('user_achievements', ['achievement' => 'Guardian']);
    }
}
