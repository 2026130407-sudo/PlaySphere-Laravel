<?php

namespace Tests\Feature\Admin;

use App\Enums\RoleName;
use App\Models\Admin;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\ArticleSource;
use App\Providers\AppServiceProvider;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SampleAdminSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\AdminTestCase;
use Tests\TemporaryMysql;

class DatabaseTest extends AdminTestCase
{
    public function test_tests_run_on_a_temporary_server_only(): void
    {
        $server = DB::selectOne('select database() as name, @@datadir as folder');

        $this->assertMatchesRegularExpression('/^playsphere_tests/', $server->name);
        $this->assertTrue(TemporaryMysql::isTemporary($server->folder));
        $this->assertFalse(TemporaryMysql::isTemporary('D:\laragon\data\mysql-8.4\\'));
    }

    public function test_every_table_is_labelled_with_its_group(): void
    {
        $tables = DB::select('select table_name as name, table_comment as label from information_schema.tables where table_schema = database()');

        $this->assertCount(36, $tables);
        foreach ($tables as $table) {
            $this->assertMatchesRegularExpression('/^[A-K] [A-Z ]+: \S/', $table->label, $table->name);
        }
    }

    public function test_the_application_refuses_every_other_database(): void
    {
        foreach (['playsphere', 'playsphere_laravel_test', 'playsphere_admin_test'] as $name) {
            config(['database.connections.mysql.database' => $name]);
            $this->assertThrows(fn () => (new AppServiceProvider($this->app))->boot(), RuntimeException::class);
        }
    }

    public function test_the_database_account_cannot_open_the_real_database(): void
    {
        $this->expectException(QueryException::class);
        DB::select('select 1 from playsphere.users limit 1');
    }

    /** "composer install" on a new computer starts the program before there is an .env. */
    public function test_without_settings_the_program_starts_and_never_uses_root(): void
    {
        $config = file_get_contents(config_path('database.php'));

        $this->assertStringContainsString("env('DB_DATABASE', 'playsphere_laravel')", $config);
        $this->assertStringContainsString("env('DB_USERNAME', 'playsphere_app')", $config);
        $this->assertStringNotContainsString("'root'", $config);
    }

    public function test_the_sample_data_is_complete_and_can_be_loaded_twice(): void
    {
        config(['playsphere.sample_admin_password' => 'Sample-password-1']);
        $this->seed();
        $this->seed();

        $this->assertSame([3, 9, 8, 24], [Admin::count(), Article::count(), ArticleCategory::count(), ArticleSource::count()]);
        $this->assertTrue(Admin::where('email', 'moderator@example.test')->firstOrFail()->hasRole(RoleName::Moderator));

        foreach (Article::with(['category', 'sources'])->get() as $article) {
            $this->assertNotEmpty($article->body);
            $this->assertNotEmpty($article->sources);
            $this->assertNotNull($article->published_at);
        }
    }

    public function test_no_sample_accounts_without_a_password_setting(): void
    {
        config(['playsphere.sample_admin_password' => null]);
        $this->seed();
        $this->assertSame(0, Admin::count());
    }

    public function test_a_category_or_role_in_use_cannot_be_deleted(): void
    {
        $this->seed();
        $this->assertThrows(fn () => Article::firstOrFail()->category->delete(), QueryException::class);
        $admin = Admin::factory()->create();
        $this->assertThrows(fn () => $admin->role->delete(), QueryException::class);
    }

    public function test_an_article_stays_when_its_author_is_removed(): void
    {
        $this->seed();
        $admin = Admin::factory()->create();
        $article = Article::firstOrFail();
        $article->author()->associate($admin)->save();
        $admin->delete();

        $this->assertNull($article->fresh()->admin_id);
    }

    public function test_the_first_super_admin_is_created_by_the_command(): void
    {
        $this->seed();
        $ask = fn (string $password, string $repeat) => $this->artisan('admin:create-super')
            ->expectsQuestion('Name', 'First Admin')->expectsQuestion('Email', 'first@example.test')
            ->expectsQuestion('Password (hidden while typing)', $password)->expectsQuestion('Repeat the password', $repeat);

        $ask('short1', 'short1')->assertFailed()->run();
        $ask('Long-enough-1', 'something else')->assertFailed()->run();
        $this->assertFalse(Admin::where('email', 'first@example.test')->exists());

        $ask('Long-enough-1', 'Long-enough-1')->assertSuccessful()->run();
        $admin = Admin::where('email', 'first@example.test')->firstOrFail();
        $this->assertTrue($admin->hasRole(RoleName::SuperAdmin));
        $this->assertTrue(Hash::check('Long-enough-1', $admin->password));
    }

    public function test_sample_accounts_are_only_made_for_roles_that_nobody_has(): void
    {
        config(['playsphere.sample_admin_password' => 'Quiet-lake-61']);
        $this->seed(RoleSeeder::class);
        $boss = Admin::factory()->withRole(RoleName::SuperAdmin)->create();
        $this->seed(SampleAdminSeeder::class);
        $this->seed(SampleAdminSeeder::class);
        $this->assertSame(['admin@example.test', 'moderator@example.test'], Admin::whereKeyNot($boss->id)->orderBy('email')->pluck('email')->all());
    }

    public function test_the_seeders_can_run_twice_without_adding_anything_twice(): void
    {
        $count = fn () => array_map(fn (string $table) => DB::table($table)->count(), ['admin_roles', 'admins', 'articles', 'article_categories', 'article_sources', 'games', 'avatars', 'challenges', 'achievements', 'vault_items']);
        config(['playsphere.sample_admin_password' => null]);
        $this->seed();
        $first = $count();
        $this->seed();
        $this->assertSame($first, $count());
        $this->assertSame(0, Admin::count(), 'no administrator without a password chosen by somebody');
    }
}
