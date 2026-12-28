<?php

namespace Tests\Feature\Player;

use App\Support\Clock;
use Tests\PlayerTestCase;

class LeaderboardTest extends PlayerTestCase
{
    private function names(string $period): array
    {
        return array_column($this->getJson("/api/leaderboard?period=$period")->assertOk()->json('rows'), 'name');
    }

    public function test_players_are_ranked_by_the_xp_of_the_period(): void
    {
        [$a, $b, $c] = [$this->player('Alpha'), $this->player('Beta'), $this->player('Gamma')];
        $ago = fn (int $days) => Clock::day(now()->subDays($days));
        $this->give($a, 100);
        $this->give($b, 300, 0, $ago(7));
        $this->give($c, 900, 0, $ago(30));
        $this->give($b, 40, 0, $ago(6));
        $this->player('Nothing');

        $this->assertSame(['Alpha', 'Beta'], $this->names('weekly'));
        $this->assertSame(['Beta', 'Alpha'], $this->names('monthly'));
        $this->assertSame(['Gamma', 'Beta', 'Alpha'], $this->names('alltime'));
        $this->getJson('/api/leaderboard?period=daily')->assertStatus(422);
        $this->getJson('/api/leaderboard?period[]=weekly')->assertStatus(422);
        $this->getJson('/api/leaderboard')->assertStatus(422);
    }

    public function test_equal_xp_shares_a_rank_and_spent_points_do_not_matter(): void
    {
        [$a, $b, $c] = [$this->player('Alpha'), $this->player('Beta'), $this->player('Gamma')];
        $this->give($b, 100, 500);
        $this->travel(5)->seconds();
        $this->give($a, 100, 500);
        $this->give($a, 0, 0);
        $this->give($c, 50);
        $this->as($a);
        $rows = $this->getJson('/api/leaderboard?period=weekly')->json('rows');
        $this->assertSame([[1, 'Beta', false], [1, 'Alpha', true], [3, 'Gamma', false]], array_map(fn ($r) => [$r['rank'], $r['name'], $r['you']], $rows));
        $this->assertSame(['rank', 'name', 'hero', 'level', 'xp', 'points', 'you'], array_keys($rows[0]));
    }

    public function test_hidden_and_disabled_players_are_not_listed(): void
    {
        [$a, $b] = [$this->player('Alpha'), $this->player('Beta')];
        $this->give($a, 100);
        $this->give($b, 200);
        $this->as($b);
        $this->api('prefs/save', ['set' => ['priv' => ['lb' => false]]])->assertOk();
        $this->getJson('/api/leaderboard?period=weekly')->assertJson(['hidden' => true])->assertJsonCount(1, 'rows');
        $this->api('prefs/save', ['set' => ['priv' => ['lb' => true, 'mode' => 'private']]]);
        $this->assertSame(['Alpha'], $this->names('weekly'));
        $this->api('prefs/save', ['set' => ['priv' => ['lb' => true, 'mode' => 'public']]]);
        $this->assertSame(['Beta', 'Alpha'], $this->names('weekly'));
        $b->forceFill(['is_active' => false])->save();
        $this->assertSame(['Alpha'], $this->names('weekly'));
    }

    public function test_imported_progress_never_counts(): void
    {
        $player = $this->player('Importer');
        $this->give($player, 5000, 100, null, 'import');
        $this->assertSame([], $this->names('alltime'));
        $this->assertSame([5000, 0, 6], [$this->progress($player)->xp, $this->progress($player)->ranked_xp, $this->progress($player)->level]);
        $this->give($player, 10);
        $row = $this->getJson('/api/leaderboard?period=alltime')->json('rows.0');
        $this->assertSame([10, 1], [$row['xp'], $row['level']], 'others see only what the server has checked');
    }

    public function test_the_list_ends_after_50_but_always_shows_the_player_who_asks(): void
    {
        for ($i = 1; $i <= 52; $i++) {
            $last = $this->player("Player$i");
            $this->give($last, 1000 - $i);
        }
        $this->assertCount(50, $this->names('weekly'));
        $this->as($last);
        $rows = $this->getJson('/api/leaderboard?period=weekly')->json('rows');
        $this->assertCount(51, $rows);
        $this->assertSame([52, 'Player52', true], [$rows[50]['rank'], $rows[50]['name'], $rows[50]['you']]);
    }
}
