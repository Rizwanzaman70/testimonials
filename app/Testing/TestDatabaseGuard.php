<?php

namespace App\Testing;

use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use PDO;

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
     * The driver the test suite is required to use.
     */
    public const REQUIRED_DRIVER = 'mysql';

    /**
     * Assert that the effective testing database is the disposable one.
     *
     * The configuration is checked first and the check is allowed to fail on
     * its own. Only when the configuration is entirely correct is the live
     * connection inspected. A misconfigured connection name or database is
     * therefore rejected before any database authentication is attempted.
     *
     * @throws TestDatabaseGuardException when the effective connection or database is not the disposable test database.
     */
    public static function assertDisposableTestDatabase(): void
    {
        self::assertConfiguredDisposableTestDatabase();

        self::assertConnectedToDisposableTestDatabase();
    }

    /**
     * Assert that the configuration points at the disposable test database.
     *
     * This check reads configuration only. It never resolves a connection and
     * never authenticates against a database, so it is safe to call from a
     * test that has deliberately misconfigured the environment.
     *
     * @throws TestDatabaseGuardException when the configuration does not describe the disposable test database.
     */
    public static function assertConfiguredDisposableTestDatabase(): void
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

        if ($effectiveDriver !== self::REQUIRED_DRIVER) {
            $violations[] = sprintf(
                'the effective driver is [%s], expected [%s] — SQLite cannot demonstrate MySQL composite foreign-key rejection',
                $effectiveDriver,
                self::REQUIRED_DRIVER,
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
            throw self::violation($violations);
        }
    }

    /**
     * Assert that the live connection really is the disposable MySQL database.
     *
     * The configuration can name a connection whose server reports a
     * different database, so this check asks the server which database it has
     * actually selected rather than trusting the configured name.
     *
     * The write connection is inspected, because that is the connection the
     * destructive `migrate:fresh` runs against. A read replica would report
     * a different database and a different driver from the one that is
     * actually about to be dropped.
     *
     * @throws TestDatabaseGuardException when the connected database or driver is not the disposable test database.
     */
    public static function assertConnectedToDisposableTestDatabase(): void
    {
        $connection = self::resolveTestingConnection();

        $effectiveDriver = self::connectedDriverName($connection);

        if ($effectiveDriver !== self::REQUIRED_DRIVER) {
            throw self::violation([
                sprintf(
                    'the connected driver is [%s], expected [%s]',
                    $effectiveDriver,
                    self::REQUIRED_DRIVER,
                ),
            ]);
        }

        $connectedDatabase = self::connectedDatabaseName($connection);

        if ($connectedDatabase !== self::REQUIRED_DATABASE) {
            throw self::violation([
                sprintf(
                    'the connected database is [%s], expected [%s]',
                    $connectedDatabase,
                    self::REQUIRED_DATABASE,
                ),
            ]);
        }
    }

    /**
     * Resolve the connection that the test suite is required to use.
     *
     * @throws TestDatabaseGuardException when the required connection is not configured.
     */
    private static function resolveTestingConnection(): Connection
    {
        $connectionConfig = config('database.connections.'.self::REQUIRED_CONNECTION);

        if (! is_array($connectionConfig)) {
            throw self::violation([
                sprintf('the connection [%s] is not configured', self::REQUIRED_CONNECTION),
            ]);
        }

        return app(DatabaseManager::class)->connection(self::REQUIRED_CONNECTION);
    }

    /**
     * Get the name of the database the server has actually selected.
     *
     * The query runs against the write connection, because that is the
     * connection the destructive operation is about to reach.
     *
     * @throws TestDatabaseGuardException when the server does not report a connected database.
     */
    private static function connectedDatabaseName(Connection $connection): string
    {
        $selected = $connection->selectOne('SELECT DATABASE() AS name', [], false);

        if (! is_object($selected) || ! isset($selected->name)) {
            throw self::violation([
                'the server did not report a connected database',
            ]);
        }

        return (string) $selected->name;
    }

    /**
     * Get the driver of the write connection.
     *
     * The driver is read from the PDO handle itself rather than from the
     * configuration, so that the check reports the driver that is actually
     * connected.
     *
     * @throws TestDatabaseGuardException when the driver cannot be determined.
     */
    private static function connectedDriverName(Connection $connection): string
    {
        $driver = $connection->getPdo()->getAttribute(PDO::ATTR_DRIVER_NAME);

        if (! is_string($driver)) {
            throw self::violation([
                'the connection did not report a driver',
            ]);
        }

        return $driver;
    }

    /**
     * Build the exception thrown when the guard refuses to continue.
     *
     * @param  array<int, string>  $violations
     */
    private static function violation(array $violations): TestDatabaseGuardException
    {
        return new TestDatabaseGuardException(sprintf(
            'Refusing to run a destructive database operation: %s. The test suite only ever '
            .'operates on the disposable [%s] database via the [%s] connection.',
            implode('; ', $violations),
            self::REQUIRED_DATABASE,
            self::REQUIRED_CONNECTION,
        ));
    }
}
