<?php

namespace Tests;

use App\Models\Player;
use App\Services\Player\Accounts;
use App\Services\Player\Catalogue;
use App\Services\Player\Progress;
use App\Support\Clock;
use App\Support\Login;
use Database\Seeders\CatalogueSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

/** Tests of the player side. They talk to the API in the same way as the pages do. */
abstract class PlayerTestCase extends TestCase
{
    protected const PASSWORD = 'Quiet-river-42';

    protected const HEADERS = ['X-Requested-With' => 'PlaySphere', 'Sec-Fetch-Site' => 'same-origin'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogueSeeder::class);
        // noon in Malaysia, so a test never runs into the next day by accident
        $this->travelTo(now('Asia/Kuala_Lumpur')->setTime(12, 0)->utc());
    }

    protected function player(string $name = 'Tester'): Player
    {
        return app(Accounts::class)->create(['username' => $name, 'email' => strtolower($name).'@example.test', 'password' => self::PASSWORD]);
    }

    protected function as(Player $player): static
    {
        $this->app['auth']->forgetGuards();
        Login::start('player', $player->fresh());

        return $this;
    }

    protected function api(string $route, array $data = [], array $headers = []): TestResponse
    {
        // services remember the catalogue for one request; a test makes many
        $this->app->forgetInstance(Catalogue::class);

        return $this->postJson('/api/'.$route, $data, $headers + self::HEADERS + ['X-PlaySphere-Page' => (string) session(Login::PAGE, '')]);
    }

    /** Opens a game, waits and reports the result. */
    protected function finish(string $game, int|float|null $score = null, int $wait = 30, int $event = 1): TestResponse
    {
        $token = $this->api('game/open', ['game' => $game])->assertOk()->json('play');
        $this->travel($wait)->seconds();

        return $this->api('game/complete', ['game' => $game, 'play' => $token, 'event' => $event, 'score' => $score ?? DB::table('games')->where('code', $game)->value('min_score')]);
    }

    protected function progress(Player $player): object
    {
        return DB::table('user_progress')->where('user_id', $player->id)->first();
    }

    /** XP, points and the leaderboard number always equal the sum of the reward history. */
    protected function assertBalanced(Player $player): void
    {
        $sum = DB::table('reward_transactions')->where('user_id', $player->id)
            ->selectRaw("COALESCE(SUM(xp), 0) AS xp, COALESCE(SUM(points), 0) AS points, COALESCE(SUM(IF(source = 'server', xp, 0)), 0) AS ranked")->first();
        $has = $this->progress($player);
        $this->assertSame([(int) $sum->xp, (int) $sum->points, (int) $sum->ranked, 1 + intdiv((int) $sum->xp, 1000)], [$has->xp, $has->points, $has->ranked_xp, $has->level]);
    }

    protected function give(Player $player, int $xp, int $points = 0, ?string $day = null, string $source = 'server'): void
    {
        static $n = 0;
        app(Progress::class)->reward($player->id, 'mood:test'.$n++, 'mood', 'Test', $xp, $points, $source, null, $day ?? Clock::today());
    }
}
