<?php

namespace Tests;

use App\Testing\TestDatabaseGuard;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    /**
     * Verify the disposable test database before the suite refreshes it.
     *
     * `RefreshDatabase` runs `migrate:fresh` against the application's default
     * connection when the test case is set up. That command drops every table
     * it finds, so the effective connection and database name are checked here,
     * before the destructive command runs, rather than in a test that executes
     * afterwards.
     */
    protected function beforeRefreshingDatabase()
    {
        TestDatabaseGuard::assertDisposableTestDatabase();
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
