<?php

/**
 * A single concurrent space creation, run in its own process.
 *
 * The worker boots the application against the disposable test database, waits
 * for the shared barrier so that every worker starts writing at the same
 * moment, and then creates one space for the given owner.
 *
 * It prints a single JSON object describing what happened, which the parent
 * test reads.
 *
 * The worker is a separate process, so it does not inherit the test suite's
 * environment. The parent points it at the disposable test database through the
 * environment, and the worker verifies that target for itself before it writes
 * anything — the parent's own checks do not travel with the child, so a
 * worker must not rely on them.
 */

use App\Actions\Space\AcceptTestimonialAction;
use App\Actions\Space\CreateSpaceAction;
use App\Exceptions\SpaceQuotaExceededException;
use App\Exceptions\SpaceSlugTakenException;
use App\Models\Space;
use App\Models\User;
use App\Testing\TestDatabaseGuard;
use App\Testing\TestDatabaseGuardException;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

/**
 * Refuse to continue, without writing anything.
 *
 * The refusal is reported on standard error, so that the parent can tell a
 * worker's refusal apart from a worker's successful result.
 */
function refuse(string $reason): never
{
    fwrite(STDERR, $reason."\n");

    exit(1);
}

// The environment the parent pointed this worker at. The worker needs it
// before the application is booted, because the boot reads it.
$expectedDatabase = getenv('DB_TEST_DATABASE');

if ($expectedDatabase === false || $expectedDatabase === '') {
    refuse('The worker received no database environment.');
}

$payload = json_decode(stream_get_contents(STDIN) ?: '{}', true);

if (! is_array($payload)) {
    refuse('The worker received no usable payload.');
}

require __DIR__.'/../../../vendor/autoload.php';

$app = require __DIR__.'/../../../bootstrap/app.php';

$app->make(Kernel::class)->bootstrap();

// The worker writes through the disposable testing connection, regardless of
// what the environment says the default connection is.
config()->set('database.default', TestDatabaseGuard::REQUIRED_CONNECTION);

/*
|--------------------------------------------------------------------------
| Verify the target before writing anything
|--------------------------------------------------------------------------
|
| The worker checks three things, in this order, and refuses to write if any
| of them fails:
|
|  1. The configured connection name, driver and database name. This is read
|     from configuration only, so a misconfigured environment is rejected
|     before any authentication is attempted.
|  2. The database the server has actually selected. The configuration can
|     name one database while the server reports another, so the server is
|     asked directly.
|  3. The driver of the live PDO handle, read from the handle rather than
|     from the configuration.
|
| The first two checks are the guard's own checks, so that the worker and the
| test suite agree on what "the disposable test database" means. The guard
| also compares the effective database against the development database, which
| is checked here as well: a worker that was pointed at the development
| database must refuse to write to it even though the name is not the one the
| guard requires.
|
*/

try {
    TestDatabaseGuard::assertConfiguredDisposableTestDatabase();
} catch (TestDatabaseGuardException $exception) {
    refuse('The worker refused to run: '.$exception->getMessage());
}

$connection = config('database.connections.'.TestDatabaseGuard::REQUIRED_CONNECTION);

if (! is_array($connection)) {
    refuse('The worker refused to run: the disposable testing connection is not configured.');
}

// The environment the parent named must be the database the worker resolves,
// and the worker must not have been pointed at the development database.
if ((string) $connection['database'] !== $expectedDatabase) {
    refuse(sprintf(
        'The worker refused to run: it resolved the database [%s], but was pointed at [%s].',
        (string) $connection['database'],
        $expectedDatabase,
    ));
}

$developmentDatabase = (string) config('database.connections.mysql.database');

if ($developmentDatabase !== '' && strcasecmp($expectedDatabase, $developmentDatabase) === 0) {
    refuse('The worker refused to run: it was pointed at the development database.');
}

try {
    TestDatabaseGuard::assertConnectedToDisposableTestDatabase();
} catch (TestDatabaseGuardException $exception) {
    refuse('The worker refused to run: '.$exception->getMessage());
}

$owner = User::query()->find($payload['owner_id']);

if ($owner === null) {
    refuse('The worker could not find the owner.');
}

/*
|--------------------------------------------------------------------------
| Announce readiness and wait for the barrier
|--------------------------------------------------------------------------
|
| The worker announces that it is at the barrier — and about to wait — by
| creating its own readiness marker. The parent releases the barrier only
| once every worker's marker exists, so the overlap between the writes is
| established by observation rather than assumed: a worker that was still
| booting when the barrier opened would arrive late and the contention the
| test is about would never occur.
|
| The marker is removed by the parent, together with the barrier itself, once
| the run has finished. The worker removes its own marker if it refuses, so
| that a failed worker does not leave a marker behind that would make the
| parent believe a worker is waiting when it is not.
|
*/

$barrier = $payload['barrier'];
$ready = $payload['ready'] ?? null;

if (! is_string($barrier) || $barrier === '' || ! is_string($ready) || $ready === '') {
    refuse('The worker received no barrier paths.');
}

if (@file_put_contents($ready, (string) getmypid()) === false) {
    refuse('The worker could not announce its readiness.');
}

// Wait for the barrier, so that every worker writes at the same moment.
$deadline = microtime(true) + 30;

while (! file_exists($barrier)) {
    if (microtime(true) > $deadline) {
        @unlink($ready);

        refuse('The worker timed out waiting for the barrier.');
    }

    usleep(2000);
}

try {
    if (isset($payload['collection_space_id'])) {
        $space = Space::query()->findOrFail($payload['collection_space_id']);
        app(AcceptTestimonialAction::class)->execute($space, $space->collectionFields()->get(), [
            'name' => $payload['title'],
            'email' => 'guest@example.com',
            'text' => 'A great experience.',
        ], config('testimonials.disclosure.current_version'));
        echo json_encode(['ok' => true]);
    } else {
        $space = app(CreateSpaceAction::class)->execute($owner, [
            'title' => $payload['title'],
            'slug' => $payload['slug'] ?? null,
        ]);
        echo json_encode(['ok' => true, 'space_id' => $space->getKey()]);
    }
} catch (SpaceQuotaExceededException|SpaceSlugTakenException $exception) {
    echo json_encode([
        'ok' => false,
        'message' => $exception->getMessage(),
        'class' => $exception::class,
    ]);
} catch (Throwable $exception) {
    echo json_encode([
        'ok' => false,
        'message' => $exception->getMessage(),
        'class' => $exception::class,
    ]);
}

DB::disconnect();
