<?php

namespace Tests\Feature\Admin;

use App\Enums\GameStatus;
use App\Enums\VersionStatus;
use App\Exceptions\PackageRefused;
use App\Models\Game;
use App\Models\GameVersion;
use App\Services\Games\GameVersions;
use App\Services\Games\PackageCheck;
use App\Services\Games\PackageStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\AdminTestCase;
use Tests\GameFiles;
use ZipArchive;

/** Uploaded ZIP files are not trusted: what is accepted, what is refused, and that a refused file leaves nothing behind. */
class GamePackageTest extends AdminTestCase
{
    use GameFiles;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpGameFiles();
    }

    /** Checks and unpacks like an upload. Returns the problems, or an empty list. */
    private function problems(UploadedFile $zip): array
    {
        try {
            app(PackageStore::class)->unpack($zip->getPathname(), app(PackageCheck::class)->inspect($zip->getPathname()), 'dots', 1);
        } catch (PackageRefused $e) {
            $this->assertSame([], $this->stored(), 'a refused file may leave nothing behind');

            return $e->problems;
        }

        return [];
    }

    private function assertRefused(string $reason, UploadedFile $zip): void
    {
        $this->assertStringContainsString($reason, implode(' ', $this->problems($zip)));
    }

    public function test_a_good_game_is_stored_with_its_start_page_at_the_top(): void
    {
        $this->assertSame([], $this->problems($this->zip()));
        [$folder] = File::directories($this->gameFolder.'/disk/packages/dots');
        $this->assertEqualsCanonicalizing(['index.html', 'game.js', 'dot.png'], array_map(fn ($file) => $file->getFilename(), File::allFiles($folder)));

        // everything in one folder, with what macOS adds
        $inner = $this->zip(['My Game/index.html' => 'x', 'My Game/a/b.js' => 'y', '__MACOSX/My Game/._index.html' => 'z', 'My Game/.DS_Store' => 'z']);
        $report = app(PackageCheck::class)->inspect($inner->getPathname());
        $this->assertSame(['My Game/index.html', ['index.html', 'a/b.js'], 2], [$report->entry, array_column($report->files, 'path'), $report->bytes]);
        $this->assertSame([], $this->problems($inner));
    }

    public function test_the_start_page_must_be_clear(): void
    {
        $this->assertRefused('There is no index.html', $this->zip(['game.html' => 'x']));
        $this->assertRefused('not clear which page starts', $this->zip(['a/index.html' => 'x', 'b/index.html' => 'x']));
        $this->assertRefused('is not at the top', $this->zip(['a/index.html' => 'x', 'readme.txt' => 'x']));
        $this->assertRefused('is not at the top', $this->zip(['Index.html' => 'x']));
        // a start page at the top is clear, whatever else there is
        $this->assertSame([], $this->problems($this->zip(['index.html' => 'x', 'help/index.html' => 'x'])));
    }

    public static function badNames(): array
    {
        return [
            'traversal' => ['../evil.js', 'tries to leave its folder'],
            'traversal inside' => ['a/../../evil.js', 'tries to leave its folder'],
            'traversal in a leftover' => ['__MACOSX/../../evil.js', 'tries to leave its folder'],
            'absolute' => ['/evil.js', 'absolute path'],
            'windows drive' => ['C:/evil.js', 'Windows drive'],
            'backslash' => ['a\\evil.js', 'uses "\\"'],
            'data stream' => ['a.js:evil.php', 'one of the characters'],
            'empty part' => ['a//evil.js', 'empty part'],
            'control character' => ["a\nb.js", 'control characters'],
            'device name' => ['a/con.js', 'Windows does not allow'],
            'dot at the end' => ['a./b.js', 'Windows does not allow'],
            'htaccess' => ['.htaccess', 'hidden file'],
            'env' => ['config/.env', 'hidden file'],
            'git' => ['.git/config', 'hidden file'],
            'php' => ['shell.php', 'program for a web server'],
            'php in capitals' => ['shell.PHP5', 'program for a web server'],
            'php in the middle' => ['shell.php.png', 'program for a web server'],
            'phar' => ['a.phar', 'program for a web server'],
            'jsp' => ['a.jsp', 'program for a web server'],
            'exe' => ['setup.exe', 'is a program'],
            'batch' => ['run.bat', 'is a program'],
            'shell' => ['run.sh', 'is a program'],
            'archive' => ['more.zip', 'another archive'],
            'unknown' => ['notes.xyz', 'type .xyz'],
            'no type' => ['makefile', 'no file type'],
            'too long' => [str_repeat('a', 210).'.js', 'too long'],
        ];
    }

    #[DataProvider('badNames')]
    public function test_dangerous_names_are_refused(string $name, string $reason): void
    {
        $this->assertRefused($reason, $this->zip(['index.html' => 'x', $name => 'x']));
    }

    public function test_a_name_with_a_null_byte_is_refused(): void
    {
        $this->assertRefused('null byte', $this->patched($this->zip(['index.html' => 'x', 'evil.php#.png' => 'x']), 'evil.php#.png', "evil.php\0.png"));
    }

    public function test_links_and_passwords_are_refused(): void
    {
        $link = fn (ZipArchive $zip) => $zip->setExternalAttributesName('link.txt', ZipArchive::OPSYS_UNIX, 0120777 << 16);
        $this->assertRefused('is a link', $this->zip(['index.html' => 'x', 'link.txt' => '/etc/passwd'], $link));
        $device = fn (ZipArchive $zip) => $zip->setExternalAttributesName('a.txt', ZipArchive::OPSYS_UNIX, 0020666 << 16);
        $this->assertRefused('not an ordinary file', $this->zip(['index.html' => 'x', 'a.txt' => 'x'], $device));
        $secret = fn (ZipArchive $zip) => $zip->setEncryptionName('a.txt', ZipArchive::EM_AES_256, 'x');
        $this->assertRefused('password', $this->zip(['index.html' => 'x', 'a.txt' => 'x'], $secret));
    }

    public function test_two_files_for_one_place_are_refused(): void
    {
        $this->assertRefused('twice', $this->zip(['index.html' => 'x', 'a.js' => '1', 'A.js' => '2']));
        $this->assertRefused('twice', $this->patched($this->zip(['index.html' => 'x', 'a.js' => '1', 'b.js' => '2']), 'b.js', 'a.js'));
        $this->assertRefused('a file and a folder', $this->zip(['index.html' => 'x', 'readme' => '1', 'README/a.js' => '2']));
    }

    public function test_the_limits(): void
    {
        config(['games.package.max_files' => 3]);
        $this->assertRefused('has 4 files', $this->zip(self::GAME + ['a.js' => 'x']));
        config(['games.package.max_files' => 2000, 'games.package.max_unpacked_bytes' => 1000]);
        $this->assertRefused('unpacked game would need', $this->zip(['index.html' => str_repeat('x', 1001)]));
        config(['games.package.max_unpacked_bytes' => 209715200, 'games.package.max_depth' => 3]);
        $this->assertRefused('4 levels deep', $this->zip(['index.html' => 'x', 'a/b/c/d/e.js' => 'x']));
        $this->assertRefused('ZIP bomb', $this->zip(['index.html' => str_repeat('0', 6 * 1024 * 1024)]));
        config(['games.package.max_zip_bytes' => 100]);
        $this->assertRefused('larger than', $this->zip());
    }

    public function test_damaged_and_false_zip_files_are_refused(): void
    {
        $file = fn (string $content) => tap($this->zip(), fn ($zip) => file_put_contents($zip->getPathname(), $content));
        $good = file_get_contents($this->zip()->getPathname());
        $this->assertRefused('not a ZIP file', $file('hello, this is only text and not a ZIP file at all'));
        $this->assertRefused('not a ZIP file', $file("MZ\x90\0".$good));
        $this->assertRefused('damaged', $file(substr($good, 0, -40)));
        $this->assertRefused('damaged', $file($good.'something behind the archive'));
        // one changed byte in a stored file is found by its checksum
        $plain = fn (ZipArchive $zip) => $zip->setCompressionName('a.txt', ZipArchive::CM_STORE);
        $this->assertRefused('is damaged', $this->patched($this->zip(['index.html' => 'x', 'a.txt' => 'original words'], $plain), 'original words', 'different word'));
    }

    public function test_a_false_size_in_the_list_is_found(): void
    {
        $zip = $this->zip(['index.html' => 'x', 'a.txt' => str_repeat('b', 5000)]);
        $this->assertNotSame([], $this->problems($this->patched($zip, pack('V', 5000), pack('V', 50))));
    }

    public function test_the_content_must_match_the_name(): void
    {
        $this->assertRefused('not a real .png', $this->zip(['index.html' => 'x', 'a.png' => 'hello']));
        $this->assertRefused('program with a false name', $this->zip(['index.html' => 'x', 'a.data' => 'MZ'.str_repeat("\0", 100)]));
        $this->assertRefused('program with a false name', $this->zip(['index.html' => 'x', 'a.bin' => "\x7FELF".str_repeat("\0", 100)]));
        $this->assertRefused('contains PHP code', $this->zip(['index.html' => '<p>hi</p><?PHP system($_GET["x"]); ?>']));
        // also when the mark lies between two parts that are read one after the other
        $this->assertRefused('contains PHP code', $this->zip(['index.html' => 'x', 'a.txt' => str_repeat('ab', 131071).'<?php ']));
        $this->assertSame([], $this->problems($this->zip(['index.html' => 'x', 'a.xml' => '<?xml version="1.0"?><a/>'])));
    }

    public function test_a_refused_upload_is_kept_as_a_failed_version_and_the_next_one_repairs_it(): void
    {
        $this->actingAs($this->admin());
        $this->post('/admin/games', $this->form(['package' => $this->zip(['index.html' => 'x', 'a.php' => 'x'])]))->assertSessionHasNoErrors()->assertRedirect('/admin/games/dots');
        $game = Game::findOrFail('dots');
        $this->assertSame([GameStatus::Failed, null], [$game->status, $game->active_version_id]);
        $version = GameVersion::sole();
        $this->assertSame([VersionStatus::Failed, null, 1], [$version->status, $version->folder, $version->number]);
        $this->get('/admin/games/dots')->assertOk()->assertSee('is a program for a web server')->assertDontSee('Publish game');
        $this->patch('/admin/games/dots/publish')->assertSessionHas('error');
        $this->assertSame([GameStatus::Failed, []], [$game->fresh()->status, $this->stored()]);
        $this->assertDatabaseHas('admin_activity_logs', ['action' => 'game.upload-refused', 'subject_code' => 'dots']);

        $this->post('/admin/games/dots/versions', ['package' => $this->zip()])->assertSessionHasNoErrors()->assertSessionHas('status');
        $this->assertSame([GameStatus::Ready, 2], [$game->fresh()->status, $game->fresh()->activeVersion->number]);
    }

    public function test_versions_are_separate_and_players_keep_theirs_until_another_is_activated(): void
    {
        $game = $this->uploaded(published: true);
        $first = $game->activeVersion;
        $before = array_map(fn ($file) => md5_file($file->getPathname()), File::allFiles($this->folderOf($first)));
        $this->actingAs($this->admin());

        // the same file again
        copy($this->zip()->getPathname(), $copy = $this->gameFolder.'/same.zip');
        GameVersion::whereKey($first->id)->update(['zip_sha256' => hash_file('sha256', $copy)]);
        $this->post('/admin/games/dots/versions', ['package' => new UploadedFile($copy, 'again.zip', 'application/zip', null, true)])->assertSessionHasErrors(['package' => 'This is exactly the same ZIP file as version 1.']);

        $this->post('/admin/games/dots/versions', ['package' => $this->zip(['index.html' => 'new'])])->assertSessionHasNoErrors();
        $second = GameVersion::where('number', 2)->sole();
        $this->assertSame([$first->id, GameStatus::Published], [$game->fresh()->active_version_id, $game->fresh()->status]);
        // a bad one changes nothing for players
        $this->post('/admin/games/dots/versions', ['package' => $this->zip(['nothing.txt' => 'x'])])->assertSessionHas('error');
        $this->assertSame([$first->id, GameStatus::Published], [$game->fresh()->active_version_id, $game->fresh()->status]);

        $this->patch("/admin/games/dots/versions/$second->id/activate")->assertSessionHas('status');
        $this->assertSame($second->id, $game->fresh()->active_version_id);
        $this->assertSame($before, array_map(fn ($file) => md5_file($file->getPathname()), File::allFiles($this->folderOf($first))));
        // the active version stays, back to the old one works
        $this->delete("/admin/games/dots/versions/$second->id")->assertSessionHas('error');
        $this->assertFileExists($this->folderOf($second).'/index.html');
        $this->patch("/admin/games/dots/versions/$first->id/activate")->assertSessionHas('status');
        $this->delete("/admin/games/dots/versions/$second->id")->assertSessionHas('status');
        $this->assertDirectoryDoesNotExist($this->folderOf($second));
        $this->assertSame(VersionStatus::Removed, $second->fresh()->status);
        $this->patch("/admin/games/dots/versions/$second->id/activate")->assertSessionHas('error');
        $failed = GameVersion::where('number', 3)->sole();
        $this->patch("/admin/games/dots/versions/$failed->id/activate")->assertSessionHas('error');
        $this->assertSame($first->id, $game->fresh()->active_version_id);

        // a version of another game does not belong here
        $other = $this->uploaded('Other');
        $this->patch("/admin/games/dots/versions/$other->active_version_id/activate")->assertNotFound();
    }

    public function test_an_interrupted_upload_is_finished_as_failed(): void
    {
        $game = $this->uploaded();
        $version = $game->activeVersion;
        GameVersion::whereKey($version->id)->update(['status' => 'validating', 'created_at' => now()->subHours(2)]);
        Game::whereKey('dots')->update(['status' => 'validating', 'active_version_id' => null]);
        File::ensureDirectoryExists($left = $this->gameFolder.'/disk/temporary/left');
        touch($left, time() - 7200);
        app(GameVersions::class)->finishInterrupted();
        $this->assertSame([GameStatus::Failed, VersionStatus::Failed], [$game->fresh()->status, $version->fresh()->status]);
        $this->assertDirectoryDoesNotExist($left);
    }

    public function test_the_form_refuses_missing_wrong_and_too_large_files(): void
    {
        $this->actingAs($this->admin());
        $send = fn (array $changes) => $this->postJson('/admin/games', $this->form($changes));
        $send(['package' => null])->assertJsonValidationErrors(['package' => 'Choose the ZIP file of the game.']);
        $send(['package' => UploadedFile::fake()->create('game.rar', 10)])->assertJsonValidationErrors(['package' => 'ends with .zip']);
        $send(['package' => UploadedFile::fake()->create('game.zip', 51 * 1024)])->assertJsonValidationErrors(['package' => 'at most 50 MB']);
        $this->assertSame([24, 0, []], [Game::count(), GameVersion::count(), $this->stored()]);
        // with a script the answer is the address of the page to open
        $send([])->assertOk()->assertExactJson(['redirect' => route('admin.games.show', 'dots')]);
    }
}
