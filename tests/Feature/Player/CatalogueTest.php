<?php

namespace Tests\Feature\Player;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\PlayerTestCase;

/** The scripts show the same games, rules and numbers that the server uses. */
class CatalogueTest extends PlayerTestCase
{
    private function script(string $name): string
    {
        return File::get(public_path("js/$name.js"));
    }

    public function test_games_in_the_library_match_the_database_and_have_their_files(): void
    {
        preg_match_all("/\{id:'([^']+)',t:(?:'((?:[^'\\\\]|\\\\.)*)'|\"([^\"]*)\")/", $this->script('catalog'), $found, PREG_SET_ORDER);
        $games = DB::table('games')->orderBy('position')->get();
        $this->assertCount(24, $games);
        $this->assertSame($games->map(fn ($g) => [$g->code, $g->title])->all(), array_map(fn ($m) => [$m[1], stripslashes($m[2] ?: $m[3])], $found));

        foreach ($games as $game) {
            $this->assertFileExists(public_path("arcade/$game->code.html"));
            $this->assertArrayHasKey($game->code, config('game_saves.keys'));
        }
        $this->assertCount(24, File::glob(public_path('arcade/*.html')));
    }

    public function test_every_game_has_its_own_cover_art_with_a_known_source(): void
    {
        $sources = File::get(base_path('docs/ARTWORK_ATTRIBUTION.md'));
        $games = DB::table('games')->orderBy('code')->get();
        $pictures = [];

        foreach ($games as $game) {
            $file = public_path("assets/images/games/$game->code.webp");
            $this->assertFileExists($file);
            [$width, $height, $type] = getimagesize($file);
            $this->assertSame([960, 576, IMAGETYPE_WEBP], [$width, $height, $type], $game->code);
            $this->assertLessThan(150 * 1024, filesize($file), $game->code);
            $this->assertMatchesRegularExpression('/^\| '.preg_quote($game->title, '/').' \| `'.preg_quote($game->code, '/').'\.webp` \| .+ \| (Original|With third-party (models|map data)) \| .+ \|$/m', $sources);
            $pictures[] = md5_file($file);
        }
        $this->assertCount(24, array_unique($pictures));
        $this->assertCount(24, File::files(public_path('assets/images/games')));
        $this->assertStringContainsString('assets/images/games/${g.id}.webp', $this->script('main'));
    }

    public function test_games_show_players_no_notes_of_the_developers(): void
    {
        foreach (File::glob(public_path('arcade/*.html')) as $file) {
            $this->assertDoesNotMatchRegularExpression('/provisional\)|provisional local|until backend|storage demo|\(Frontend\)/i', File::get($file), basename($file));
        }
    }

    public function test_challenges_and_achievements_match(): void
    {
        $main = $this->script('main');

        foreach (DB::table('challenges')->get() as $challenge) {
            $this->assertStringContainsString("['$challenge->code','$challenge->title','$challenge->description',$challenge->xp,", $main);
        }
        foreach (DB::table('achievements')->get() as $achievement) {
            $this->assertMatchesRegularExpression("/\['".preg_quote($achievement->code)."','".preg_quote($achievement->description)."','\w+',\(\)=>\[[\w.]+,$achievement->target\]\]/", $main);
        }
        $this->assertSame([5, 6], [DB::table('challenges')->count(), DB::table('achievements')->count()]);
    }

    public function test_the_numbers_of_the_rules_match(): void
    {
        $scripts = $this->script('main').$this->script('games').$this->script('profile');
        $rules = config('playsphere.game');

        foreach (['GAME_XP' => $rules['xp'], 'GAME_PTS' => $rules['points'], 'GAME_DAILY_CAP' => $rules['daily_cap'], 'MIN_SECS' => $rules['min_seconds'], 'GAP_SECS' => $rules['gap_seconds']] as $name => $value) {
            $this->assertMatchesRegularExpression("/\b$name=$value\b/", $scripts);
        }
        foreach (config('playsphere.moods') as $mood => $score) {
            $this->assertMatchesRegularExpression("/\['$mood','[^']+',$score\]/u", $scripts);
        }
        foreach (DB::table('vault_items')->get() as $badge) {
            $this->assertMatchesRegularExpression("/\[$badge->id,'".preg_quote($badge->name)."','[^']+',$badge->cost,/", $scripts);
        }
    }

    public function test_heroes_match_and_have_their_artwork(): void
    {
        $avatar = $this->script('avatar');
        $heroes = DB::table('avatars')->orderBy('position')->get();
        $this->assertCount(40, $heroes);

        foreach ($heroes as $hero) {
            $this->assertStringContainsString("['$hero->code','$hero->name','$hero->role','$hero->category',", $avatar);
            $this->assertFileExists(public_path("assets/avatars/characters/$hero->code.webp"));
            $this->assertFileExists(public_path("assets/avatars/characters/thumbs/$hero->code.webp"));
        }
        foreach (config('playsphere.avatar.auras') as $id => $name) {
            $this->assertStringContainsString("{id:'$id',name:'$name',", $avatar);
        }
        foreach (config('playsphere.avatar.realms') as $realm) {
            $this->assertStringContainsString("{id:'$realm',name:", $avatar);
        }
    }

    public function test_names_of_demo_profiles_are_reserved(): void
    {
        preg_match_all("/^ \['(\w+)','[\w-]+',\[/m", $this->script('demo'), $names);
        $this->assertCount(15, $names[1]);
        $this->assertSame([], array_diff(array_map('strtolower', $names[1]), config('playsphere.reserved_names')));
    }
}
