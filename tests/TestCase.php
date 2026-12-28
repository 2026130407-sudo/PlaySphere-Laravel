<?php

namespace Tests;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;

/** Tests run in the database playsphere_laravel_test. Each one undoes its own changes, nothing is ever emptied. */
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
        if (! preg_match('/^playsphere_laravel_test(_[1-9])?$/D', (string) config('database.connections.mysql.database'))) {
            throw new RuntimeException('Stopped for safety: tests may only use a test database.');
        }

        if (! self::$migrated) {
            Artisan::call('migrate', ['--force' => true]);
            self::$migrated = true;
        }

        return parent::setUpTraits();
    }
}
