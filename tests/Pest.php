<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Test database guard doubles
|--------------------------------------------------------------------------
|
| The live checks of the test database guard are driven by controlled
| connection doubles. A double replaces the cached connection instance in the
| DatabaseManager, which is only safe while no enclosing transaction is
| managed on that connection: `RefreshDatabase` would otherwise roll back on
| the double instead of on the live connection it opened the transaction on.
|
| These tests therefore run without `RefreshDatabase`. They only read the
| connected database name and the PDO driver from the disposable database, so
| they need no schema and no migration of their own.
|
*/

pest()->extend(TestCase::class)
    ->in('DatabaseGuard');

/*
|--------------------------------------------------------------------------
| Concurrency tests
|--------------------------------------------------------------------------
|
| These tests exercise what happens when two space creations for one account
| run at the same time, against the disposable test database.
|
| They run without `RefreshDatabase`, because that trait wraps the default
| connection in a transaction. A second connection cannot see the rows another
| connection wrote inside an uncommitted transaction, so the concurrency these
| tests are about would never actually happen. The schema is migrated once for
| the suite and each test cleans up the rows it created.
|
| Every connection used here points at the disposable test database, which the
| test database guard verifies before the suite runs.
|
*/

pest()->extend(TestCase::class)
    ->in('Concurrency');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}
