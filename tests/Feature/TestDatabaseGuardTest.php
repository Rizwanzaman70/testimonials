<?php

use App\Testing\TestDatabaseGuard;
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
    config()->set('database.default', 'mysql');
    config()->set('database.connections.mysql.database', 'Testimonials');

    expect(fn () => TestDatabaseGuard::assertDisposableTestDatabase())
        ->toThrow(RuntimeException::class);
});

it('refuses to operate on a database that is not the disposable one', function () {
    config()->set('database.connections.mysql_testing.database', 'some_other_database');

    expect(fn () => TestDatabaseGuard::assertDisposableTestDatabase())
        ->toThrow(RuntimeException::class);
});

it('refuses to operate on a connection that is not the testing connection', function () {
    config()->set('database.default', 'mysql');

    expect(fn () => TestDatabaseGuard::assertDisposableTestDatabase())
        ->toThrow(RuntimeException::class);
});

it('refuses to operate on a driver that cannot demonstrate MySQL constraints', function () {
    config()->set('database.connections.mysql_testing.driver', 'sqlite');

    expect(fn () => TestDatabaseGuard::assertDisposableTestDatabase())
        ->toThrow(RuntimeException::class);
});
