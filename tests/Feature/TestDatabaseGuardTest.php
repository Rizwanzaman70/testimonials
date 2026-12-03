<?php

use App\Testing\TestDatabaseGuard;
use App\Testing\TestDatabaseGuardException;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Test database safety
|--------------------------------------------------------------------------
|
| The test suite refreshes the database between test cases with
| `migrate:fresh`, which drops every table it finds. The effective connection
| and database name are therefore checked *before* that command runs, not
| afterwards.
|
| The negative cases below misconfigure the environment on purpose, so the
| configuration is snapshotted before each test and restored afterwards.
| Laravel resolves the connections to transaction lazily, in its teardown
| callbacks, so a leaked default connection would send that teardown to the
| development database instead of the disposable one.
|
| The cases that need a *live* connection in an unexpected state live in
| `tests/DatabaseGuard`, where they are driven by controlled connection
| doubles rather than by real databases. The CI MySQL service only holds the
| disposable `testimonials_test` database and its user only has privileges on
| it, so a test that reached for the development database would pass locally
| and fail in CI.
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
| The restore above has to happen before Laravel reads the default connection in
| its teardown callbacks. This second hook runs straight after it, and fails
| the test if a negative case left the default connection pointing somewhere
| else. Laravel resolves the connections to transaction lazily, so a leaked
| default connection would send that teardown to the development database.
|
*/
afterEach(function () {
    expect(config('database.default'))->toBe(TestDatabaseGuard::REQUIRED_CONNECTION);
});

/*
|--------------------------------------------------------------------------
| Tests
|--------------------------------------------------------------------------
*/

it('runs the suite against the dedicated disposable MySQL test database', function () {
    $connection = DB::connection();

    expect(config('database.default'))->toBe(TestDatabaseGuard::REQUIRED_CONNECTION)
        ->and($connection->getDriverName())->toBe('mysql')
        ->and($connection->getDatabaseName())->toBe(TestDatabaseGuard::REQUIRED_DATABASE)
        ->and($connection->getDatabaseName())->not->toBe(config('database.connections.mysql.database'));
});

it('accepts the disposable test database', function () {
    TestDatabaseGuard::assertDisposableTestDatabase();

    expect(true)->toBeTrue();
});

it('refuses to operate on the development database', function () {
    config()->set('database.connections.mysql.database', 'Testimonials');
    config()->set('database.connections.mysql_testing.database', 'Testimonials');

    expect(fn () => TestDatabaseGuard::assertDisposableTestDatabase())
        ->toThrow(TestDatabaseGuardException::class);
});

it('refuses to operate on a database that is not the disposable one', function () {
    config()->set('database.connections.mysql_testing.database', 'some_other_database');

    expect(fn () => TestDatabaseGuard::assertDisposableTestDatabase())
        ->toThrow(TestDatabaseGuardException::class);
});

it('refuses to operate on a connection that is not the testing connection', function () {
    config()->set('database.default', 'mysql_testing_invalid');

    expect(fn () => TestDatabaseGuard::assertDisposableTestDatabase())
        ->toThrow(TestDatabaseGuardException::class);
});

it('refuses to operate on a driver that cannot demonstrate MySQL constraints', function () {
    config()->set('database.connections.mysql_testing.driver', 'sqlite');

    expect(fn () => TestDatabaseGuard::assertDisposableTestDatabase())
        ->toThrow(TestDatabaseGuardException::class);
});

it('refuses a database whose name differs only by case', function () {
    config()->set('database.connections.mysql_testing.database', 'Testimonials_Test');

    expect(fn () => TestDatabaseGuard::assertDisposableTestDatabase())
        ->toThrow(TestDatabaseGuardException::class);
});

it('rejects a misconfigured connection without attempting a database connection', function () {
    config()->set('database.default', 'mysql_testing_invalid');
    config()->set('database.connections.mysql_testing_invalid.username', 'root');
    config()->set('database.connections.mysql_testing_invalid.password', '');

    expect(fn () => TestDatabaseGuard::assertConfiguredDisposableTestDatabase())
        ->toThrow(TestDatabaseGuardException::class);
});

it('restores the default connection after a negative case', function () {
    config()->set('database.default', 'mysql');

    expect(fn () => TestDatabaseGuard::assertDisposableTestDatabase())
        ->toThrow(TestDatabaseGuardException::class);

    expect(config('database.default'))->toBe('mysql');
});
