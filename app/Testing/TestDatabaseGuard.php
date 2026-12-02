<?php

namespace App\Testing;

use RuntimeException;

/**
 * Guards the disposable test database against destructive operations.
 *
 * The test suite refreshes the database between test cases by running
 * `migrate:fresh` against the application's default connection. That is a
 * destructive command, and it must never be able to reach the development or
 * the production database.
 *
 * This guard is invoked *before* the destructive command runs, rather than
 * afterwards, so that a misconfigured environment fails closed instead of
 * having already dropped the tables it should not have.
 */
final class TestDatabaseGuard
{
    /**
     * The connection the test suite is required to use.
     */
    public const REQUIRED_CONNECTION = 'mysql_testing';

    /**
     * The database the test suite is required to target.
     */
    public const REQUIRED_DATABASE = 'testimonials_test';

    /**
     * Assert that the effective testing database is the disposable one.
     *
     * @throws RuntimeException when the effective connection or database is not the disposable test database.
     */
    public static function assertDisposableTestDatabase(): void
    {
        $defaultConnection = (string) config('database.default');

        $effectiveDriver = (string) config("database.connections.{$defaultConnection}.driver");
        $effectiveDatabase = (string) config("database.connections.{$defaultConnection}.database");
        $developmentDatabase = (string) config('database.connections.mysql.database');

        $violations = [];

        if ($defaultConnection !== self::REQUIRED_CONNECTION) {
            $violations[] = sprintf(
                'the default connection is [%s], expected [%s]',
                $defaultConnection,
                self::REQUIRED_CONNECTION,
            );
        }

        if ($effectiveDriver !== 'mysql') {
            $violations[] = sprintf(
                'the effective driver is [%s], expected [mysql] — SQLite cannot demonstrate MySQL composite foreign-key rejection',
                $effectiveDriver,
            );
        }

        if ($effectiveDatabase !== self::REQUIRED_DATABASE) {
            $violations[] = sprintf(
                'the effective database is [%s], expected [%s]',
                $effectiveDatabase,
                self::REQUIRED_DATABASE,
            );
        }

        if ($developmentDatabase !== '' && strcasecmp($effectiveDatabase, $developmentDatabase) === 0) {
            $violations[] = sprintf(
                'the effective database [%s] is the same as the development database',
                $effectiveDatabase,
            );
        }

        if ($violations !== []) {
            throw new RuntimeException(sprintf(
                'Refusing to run a destructive database operation: %s. The test suite only ever '
                .'operates on the disposable [%s] database via the [%s] connection.',
                implode('; ', $violations),
                self::REQUIRED_DATABASE,
                self::REQUIRED_CONNECTION,
            ));
        }
    }
}
