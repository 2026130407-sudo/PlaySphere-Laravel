<?php

namespace Tests;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Tests run on a temporary MySQL server, see TemporaryMysql. Each one undoes its own changes. */
abstract class TestCase extends BaseTestCase
{
    use DatabaseTransactions;

    private static bool $migrated = false;

    protected function setUp(): void
    {
        parent::setUp();
        // tests do not need the built CSS and JavaScript
        $this->withoutVite();
    }

    /** Adds missing tables once per run, before the first test starts its transaction. */
    protected function setUpTraits(): array
    {
        if (! preg_match('/^playsphere_tests(_[1-9])?$/D', (string) config('database.connections.mysql.database'))
            || ! TemporaryMysql::isTemporary(DB::selectOne('select @@datadir as folder')->folder)) {
            throw new RuntimeException('Stopped for safety: tests may only use a temporary MySQL server.');
        }

        if (! self::$migrated) {
            Artisan::call('migrate', ['--force' => true]);
            self::$migrated = true;
        }

        return parent::setUpTraits();
    }
}
