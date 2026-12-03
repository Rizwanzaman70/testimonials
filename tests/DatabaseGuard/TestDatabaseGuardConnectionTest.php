<?php

use App\Testing\TestDatabaseGuard;
use App\Testing\TestDatabaseGuardException;
use Illuminate\Database\MySqlConnection;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Test database safety — live connection checks
|--------------------------------------------------------------------------
|
| These cases need a connection that reports the wrong database, a driver or
| a read replica. They are driven by controlled connection doubles instead of
| by real databases, because the CI MySQL service only holds the disposable
| `testimonials_test` database and its user only has privileges on it. A test
| that reached for the development database would pass locally and fail in
| CI.
|
| The doubles are installed by swapping the cached connection instance in the
| DatabaseManager. The live connection is deliberately *not* purged: purging
| disconnects it, which nulls its PDO handle and rolls back the transaction
| that `RefreshDatabase` opened on it.
|
| That swap only works safely on a connection that is not managed by an
| enclosing transaction, so this file is deliberately kept out of the
| `RefreshDatabase` suite (see `tests/Pest.php`). The disposable database is
| only read from here — `SELECT DATABASE()` and the PDO driver — so it needs
| no schema of its own and no migration is run for this file.
|
*/

$originalDatabaseDefault = null;
$originalDatabaseConnections = null;

beforeEach(function () use (&$originalDatabaseDefault, &$originalDatabaseConnections) {
    $originalDatabaseDefault = config('database.default');
    $originalDatabaseConnections = config('database.connections');
});

afterEach(function () use (&$originalDatabaseDefault, &$originalDatabaseConnections) {
    config()->set('database.default', $originalDatabaseDefault);
    config()->set('database.connections', $originalDatabaseConnections);
});

/*
|--------------------------------------------------------------------------
| Connection doubles
|--------------------------------------------------------------------------
|
| A double stands in for the `mysql_testing` connection and reports whatever
| the case under test needs it to report. It is built on top of the live
| connection, so the real write PDO is still what the guard inspects unless
| the case deliberately replaces it.
|
*/

/**
 * Resolve the connection the guard inspects.
 */
function guardConnection(): MySqlConnection
{
    $connection = app('db')->connection(TestDatabaseGuard::REQUIRED_CONNECTION);

    expect($connection)->toBeInstanceOf(MySqlConnection::class);

    return $connection;
}

/**
 * Put a connection instance in place of the cached `mysql_testing` one.
 *
 * The cached instance is replaced rather than purged, so no live connection
 * is disconnected.
 */
function swapTestingConnection(MySqlConnection $connection): void
{
    $manager = app('db');

    $connections = new ReflectionProperty($manager, 'connections');

    $connections->setValue(
        $manager,
        [TestDatabaseGuard::REQUIRED_CONNECTION => $connection] + $connections->getValue($manager),
    );
}

/**
 * Run a closure against a connection double, then restore the real one.
 *
 * @param  callable(MySqlConnection): mixed  $callback
 */
function withConnectionDouble(MySqlConnection $double, callable $callback): mixed
{
    $live = guardConnection();

    swapTestingConnection($double);

    try {
        return $callback($double);
    } finally {
        swapTestingConnection($live);
    }
}

/**
 * Build a connection double that reports a different database name.
 */
function reportingConnectionDouble(MySqlConnection $inner, string $reported): MySqlConnection
{
    return new class($inner, $reported) extends MySqlConnection
    {
        public function __construct(private MySqlConnection $inner, private string $reported)
        {
            parent::__construct(
                $inner->getPdo(),
                $inner->getDatabaseName(),
                $inner->getTablePrefix(),
                $inner->getConfig(),
            );
        }

        public function getReadPdo()
        {
            return $this->inner->getReadPdo();
        }

        public function select($query, $bindings = [], $useReadPdo = true, array $fetchUsing = [])
        {
            if (str_contains($query, 'DATABASE()')) {
                return [(object) ['name' => $this->reported]];
            }

            return $this->inner->select($query, $bindings, $useReadPdo, $fetchUsing);
        }
    };
}

/**
 * Build a connection double whose read path reports a different database.
 *
 * The read replica is simulated entirely inside the double: read queries
 * return the replica's name, while the write path keeps using the real write
 * PDO of the disposable database. No second database is ever contacted.
 */
function replicaConnectionDouble(MySqlConnection $inner, string $replicaDatabase): MySqlConnection
{
    return new class($inner, $replicaDatabase) extends MySqlConnection
    {
        public function __construct(private MySqlConnection $inner, private string $replicaDatabase)
        {
            parent::__construct(
                $inner->getPdo(),
                $inner->getDatabaseName(),
                $inner->getTablePrefix(),
                $inner->getConfig(),
            );
        }

        public function getReadPdo()
        {
            return $this->inner->getReadPdo();
        }

        public function select($query, $bindings = [], $useReadPdo = true, array $fetchUsing = [])
        {
            if ($useReadPdo && str_contains($query, 'DATABASE()')) {
                return [(object) ['name' => $this->replicaDatabase]];
            }

            return $this->inner->select($query, $bindings, $useReadPdo, $fetchUsing);
        }
    };
}

/**
 * Build a connection double whose write PDO reports a different driver.
 */
function driverMismatchedConnectionDouble(MySqlConnection $inner, string $driver): MySqlConnection
{
    return new class($inner, $driver) extends MySqlConnection
    {
        public function __construct(private MySqlConnection $inner, private string $driver)
        {
            parent::__construct(
                $inner->getPdo(),
                $inner->getDatabaseName(),
                $inner->getTablePrefix(),
                $inner->getConfig(),
            );
        }

        public function getPdo()
        {
            return new class($this->driver)
            {
                public function __construct(private string $driver) {}

                public function getAttribute(int $attribute): mixed
                {
                    return $attribute === PDO::ATTR_DRIVER_NAME ? $this->driver : null;
                }
            };
        }
    };
}

/*
|--------------------------------------------------------------------------
| Tests
|--------------------------------------------------------------------------
*/

it('connects to the disposable test database on the server', function () {
    $connected = DB::connection()->selectOne('SELECT DATABASE() AS name');

    expect($connected->name)->toBe(TestDatabaseGuard::REQUIRED_DATABASE);
});

it('reads the connected database from the write connection', function () {
    $connected = DB::connection()->selectOne('SELECT DATABASE() AS name', [], false);

    expect($connected->name)->toBe(TestDatabaseGuard::REQUIRED_DATABASE);
});

it('checks the write connection rather than a read replica', function () {
    // A read replica reports a different database while the write connection
    // stays on the disposable one. The guard has to inspect the write
    // connection, because that is the one the destructive command reaches.
    //
    // The replica is simulated by a connection double that reports a
    // different database for read queries only. No real database other than
    // the disposable one is contacted.
    $double = replicaConnectionDouble(
        DB::connection(TestDatabaseGuard::REQUIRED_CONNECTION),
        'testimonials',
    );

    withConnectionDouble($double, function () {
        $connection = guardConnection();

        expect($connection->selectOne('SELECT DATABASE() AS name')->name)->toBe('testimonials')
            ->and($connection->selectOne('SELECT DATABASE() AS name', [], false)->name)->toBe(TestDatabaseGuard::REQUIRED_DATABASE);
    });
});

it('reports the driver of the write connection', function () {
    $driver = DB::connection()->getPdo()->getAttribute(PDO::ATTR_DRIVER_NAME);

    expect($driver)->toBe('mysql');
});

it('refuses a live connection whose driver is not MySQL', function () {
    // The live check reads the driver from the PDO handle, so a connection
    // whose write PDO really reports SQLite is refused before the guard asks
    // it for the selected database.
    $double = driverMismatchedConnectionDouble(DB::connection(TestDatabaseGuard::REQUIRED_CONNECTION), 'sqlite');

    withConnectionDouble($double, function () {
        expect(guardConnection()->getPdo()->getAttribute(PDO::ATTR_DRIVER_NAME))->toBe('sqlite');

        expect(fn () => TestDatabaseGuard::assertConnectedToDisposableTestDatabase())
            ->toThrow(TestDatabaseGuardException::class);
    });
});

it('refuses a connected database whose name differs only by case', function () {
    // The server reports a differently cased name. MySQL on Linux treats
    // database names case-sensitively, so that name is a different database
    // and has to be refused. The reported name is substituted by a
    // connection double so that no second database has to be created for
    // this.
    $double = reportingConnectionDouble(
        DB::connection(TestDatabaseGuard::REQUIRED_CONNECTION),
        'Testimonials_Test',
    );

    withConnectionDouble($double, function () {
        expect(fn () => TestDatabaseGuard::assertConnectedToDisposableTestDatabase())
            ->toThrow(TestDatabaseGuardException::class);
    });
});

it('refuses the database the server reports when it is not the disposable one', function () {
    // The server reports a database that is not the disposable one, so the
    // live check has to reject it. The reported name is substituted by a
    // connection double, so no connection to another database is opened.
    $double = reportingConnectionDouble(
        DB::connection(TestDatabaseGuard::REQUIRED_CONNECTION),
        'testimonials',
    );

    withConnectionDouble($double, function () {
        expect(fn () => TestDatabaseGuard::assertConnectedToDisposableTestDatabase())
            ->toThrow(TestDatabaseGuardException::class);
    });
});

it('accepts the write connection when a read replica points elsewhere', function () {
    // The read replica reports a different database while the write
    // connection stays on the disposable one. The guard inspects the write
    // connection, so it must accept this configuration.
    $double = replicaConnectionDouble(
        DB::connection(TestDatabaseGuard::REQUIRED_CONNECTION),
        'testimonials',
    );

    withConnectionDouble($double, function () {
        TestDatabaseGuard::assertConnectedToDisposableTestDatabase();

        expect(true)->toBeTrue();
    });
});
