<?php

namespace Tests\Feature\Player;

use Illuminate\Support\Facades\DB;
use Tests\PlayerTestCase;

class ProfileTest extends PlayerTestCase
{
    public function test_the_profile_is_saved_and_checked(): void
    {
        $this->as($player = $this->player('Luna'));
        $this->player('Taken');
        $form = ['username' => 'Luna_2', 'name' => 'Luna F.', 'bio' => "Line 1\nLine 2", 'dob' => '2001-02-03', 'gender' => 'Female'];
        $state = $this->api('profile/save', $form)->assertOk()->assertJson(['username' => 'Luna_2'])->json('state');
        $this->assertSame(["Line 1\nLine 2", ['name' => 'Luna F.', 'email' => 'luna@example.test', 'dob' => '2001-02-03', 'gender' => 'Female']], [$state['bio'], $state['profile']]);

        foreach ([['username' => 'x'], ['username' => 'admin'], ['dob' => '2001-02-30'], ['dob' => '2999-01-01'], ['dob' => '1899-12-31'], ['gender' => 'Robot']] as $bad) {
            $this->assertSame([key($bad)], array_keys($this->api('profile/save', $bad + $form)->assertStatus(422)->json('fields')));
        }
        $this->api('profile/save', ['username' => 'TAKEN'] + $form)->assertStatus(409)->assertJsonStructure(['fields' => ['username']]);
        // the email and account cannot be changed from here
        $this->api('profile/save', ['email' => 'new@example.test', 'id' => 1, 'is_active' => false, 'xp' => 9999] + $form)->assertOk();
        $this->assertSame(['luna@example.test', true], [$player->fresh()->email, $player->fresh()->is_active]);
        $this->api('profile/save', ['dob' => '', 'gender' => '', 'name' => '', 'bio' => ''] + $form)->assertOk()->assertJsonPath('state.profile.dob', '');
    }

    public function test_settings_keep_only_known_values_and_can_never_give_xp(): void
    {
        $this->as($player = $this->player());
        $this->api('prefs/save', [
            'set' => ['theme' => 'light', 'sound' => true, 'remind' => '25:00', 'evil' => '<script>', 'priv' => ['lb' => false, 'mode' => 'secret']],
            'goals' => ['relax' => ['on' => true, 't' => 99], 'hack' => ['t' => 1]],
            'mygoals' => [['id' => 1, 'txt' => 'Walk', 'tgt' => 5, 'cur' => 9, 'done' => false, 'ts' => 5], ['id' => 'x', 'txt' => 'No']],
            'goalLog' => [['label' => 'Done', 'ts' => 7]], 'avAnn' => ['Champion', 'Fake'], 'reminded' => 'yesterday', 'xp' => 5000, 'ledger' => [['xp' => 1]],
        ])->assertOk();

        $state = $this->getJson('/api/state')->json('state');
        $this->assertEquals(['theme' => 'light', 'sound' => true, 'priv' => ['lb' => false]], $state['set']);
        $this->assertEquals(['relax' => ['on' => true, 't' => 10]], $state['goals']);
        $this->assertCount(1, $state['mygoals']);
        $this->assertSame([5, ['Champion'], '', 0], [$state['mygoals'][0]['cur'], $state['avAnn'], $state['reminded'], $state['totals']['xp']]);
        $this->assertEquals(['t' => 'goal', 'label' => 'Done', 'ts' => 7], $state['log'][0]);

        // a partial save leaves the rest alone
        $this->api('prefs/save', ['set' => ['theme' => 'dark']]);
        $this->assertSame(['dark', 1], [$this->getJson('/api/state')->json('state.set.theme'), count($this->getJson('/api/state')->json('state.mygoals'))]);
        $this->assertSame(1, DB::table('user_profiles')->where('user_id', $player->id)->value('show_leaderboard'));
    }

    public function test_the_hero_is_saved_with_its_look_and_only_known_names_are_accepted(): void
    {
        $this->as($player = $this->player());
        $state = $this->api('avatar/save', ['hero' => 'nyx', 'aura' => 'frost', 'realm' => 'none'])->assertOk()->json('state');
        $this->assertSame(['nyx', 'frost', 'none'], [$state['hero'], $state['loadout']['aura'], $state['loadout']['realm']]);
        $this->assertSame('Chose Nyx with the Frost glow', $state['log'][0]['label']);
        $this->assertSame('armor-f4', $this->api('avatar/save', ['hero' => 'aurelia'])->json('state.hero'), 'an earlier name still works');

        foreach ([['hero' => '../../.env'], ['hero' => null], ['hero' => 'nyx', 'aura' => 'x'], ['hero' => 'nyx', 'realm' => 'x'], ['hero' => ['nyx']]] as $bad) {
            $this->api('avatar/save', $bad)->assertStatus(422);
        }
        $this->app['auth']->forgetGuards();
        $this->as($player);
        $this->assertSame('armor-f4', $this->getJson('/api/state')->json('state.hero'));
        $this->assertSame(1, DB::table('avatar_selections')->where('user_id', $player->id)->where('is_active', true)->count());
    }

    public function test_clear_history_keeps_xp_and_reset_starts_from_zero(): void
    {
        $other = $this->player('Other');
        $this->give($other, 70);
        $this->as($player = $this->player());
        $this->finish('2048');
        $this->api('mood/log', ['mood' => 'Happy']);
        $this->api('community/post', ['text' => 'Hi']);
        $this->api('saves/store', ['game' => '2048', 'rev' => 0, 'data' => [config('game_saves.keys.2048')[0] => '5']])->assertOk();

        $state = $this->api('progress/clear')->assertOk()->json('state');
        $this->assertSame([230, 75, 0, [], []], [$state['totals']['xp'], $state['totals']['points'], $state['totals']['games'], $state['moods'], $state['posts']]);
        // clearing the history is not a way to earn the same reward again
        $this->travel(2)->minutes();
        $this->finish('2048')->assertJson(['result' => 'repeat']);

        $state = $this->api('progress/reset')->assertOk()->json('state');
        $this->assertSame([0, 0, 1, [], []], [$state['totals']['xp'], $state['totals']['points'], $state['totals']['level'], $state['ledger'], $state['seen']]);
        $this->assertBalanced($player);
        $this->assertSame(70, $this->progress($other)->xp);
        $this->assertSame(1, DB::table('user_game_saves')->where('user_id', $player->id)->count(), 'saved games stay');
    }
}
