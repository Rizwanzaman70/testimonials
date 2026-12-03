<?php

namespace App\Testing;

use RuntimeException;

/**
 * The exception thrown when the test suite is not pointed at the disposable
 * test database.
 *
 * A dedicated type exists so that a refusal by the guard can be told apart
 * from an unrelated database error. `PDOException` extends `RuntimeException`,
 * so an assertion against `RuntimeException` alone would also accept an
 * authentication failure against the development database, and the test would
 * pass for the wrong reason.
 */
final class TestDatabaseGuardException extends RuntimeException
{
    //
}
