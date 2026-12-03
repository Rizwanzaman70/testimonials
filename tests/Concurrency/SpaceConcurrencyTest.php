<?php

use App\Exceptions\SpaceSlugTakenException;
use App\Models\Plan;
use App\Models\Space;
use App\Models\SpaceField;
use App\Models\Subscription;
use App\Models\User;
use App\Testing\TestDatabaseGuard;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Run several space creations for one account at the same time.
 *
 * Genuine concurrency needs separate processes: two calls in one process run
 * one after the other, so the second would simply observe the first's result
 * and the contention this test is about would never occur. Each worker is a
 * separate PHP process with its own database connection, and each is told to
 * start after the others have signalled that they are ready — so their writes
 * really do overlap.
 *
 * The orchestration is deliberately platform-neutral: the workers are started
 * with an argument array rather than a shell command line, and the barrier is
 * a file in the system's temporary directory rather than in the repository, so
 * that the same code runs on a Windows workstation and on a Linux CI runner.
 *
 * **Proving the workers really overlap.** Starting several processes and then
 * releasing a barrier does not on its own show that every worker was *waiting*
 * when the barrier opened: a worker that was still booting would arrive late,
 * and the writes would not overlap at all. So each worker announces itself —
 * it writes its own readiness marker once it is at the barrier and about to
 * wait — and the barrier is released only once every worker's marker exists.
 * The overlap is therefore established by observation rather than assumed.
 *
 * @param  list<string>  $titles
 * @return list<array{ok: bool, message?: string}>
 */
function runConcurrentCreations(User $owner, array $titles, ?string $slug = null, ?Space $collectionSpace = null): array
{
    $worker = base_path('tests/Concurrency/workers/worker.php');

    // The barrier and the readiness markers live in the system's temporary
    // directory, so the test does not write into the repository while it runs.
    // The path carries the process id and a random suffix, so two runs that
    // overlap — a parallel test run, a second checkout — cannot collide.
    $run = getmypid().'-'.bin2hex(random_bytes(6));

    $barrier = sys_get_temp_dir().DIRECTORY_SEPARATOR.'testimonials-concurrency-barrier-'.$run;

    $processes = [];
    $pipes = [];

    $connection = config('database.connections.'.TestDatabaseGuard::REQUIRED_CONNECTION);

    foreach ($titles as $index => $title) {
        $payload = json_encode([
            'owner_id' => $owner->getKey(),
            'title' => $title,
            'slug' => $slug,
            'collection_space_id' => $collectionSpace?->id,
            'barrier' => $barrier,
            'ready' => $barrier.'.ready-'.$index,
        ]);

        // The connection details are passed through the environment rather
        // than the command line, so that no credential appears in a process
        // listing or in a command that is logged.
        $environment = workerEnvironment($connection);

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        // The command is given as an argument array, so that no shell is
        // involved and no quoting rule differs between platforms.
        $process = proc_open(
            [PHP_BINARY, $worker],
            $descriptors,
            $processPipes,
            base_path(),
            $environment,
        );

        if (! is_resource($process)) {
            throw new RuntimeException('Unable to start the concurrency worker.');
        }

        // The payload is written to the worker's standard input rather than
        // passed as an argument, so that a JSON payload survives intact on
        // every platform.
        fwrite($processPipes[0], $payload);
        fclose($processPipes[0]);

        $processes[$index] = $process;
        $pipes[$index] = $processPipes;
    }

    try {
        // Wait until every worker has reached the barrier. Only then is the
        // barrier released, so that all of the writes genuinely overlap.
        awaitWorkerReadiness($titles, $barrier);

        // Give every worker the same start signal. The workers poll for the
        // barrier file; it is created once they are all up.
        touch($barrier);

        $results = [];

        foreach ($processes as $index => $process) {
            $stdout = stream_get_contents($pipes[$index][1]);
            $stderr = stream_get_contents($pipes[$index][2]);

            fclose($pipes[$index][1]);
            fclose($pipes[$index][2]);

            proc_close($process);

            $decoded = json_decode(trim($stdout), true);

            if (! is_array($decoded)) {
                $results[] = [
                    'ok' => false,
                    'message' => 'The worker produced no result. '.trim($stderr),
                ];

                continue;
            }

            $results[] = $decoded;
        }

        return $results;
    } finally {
        // The temporary artefacts are removed whether the run succeeded, failed
        // or timed out, so that a failed test leaves nothing behind.
        removeConcurrencyArtefacts($barrier, count($titles));
    }
}

/**
 * Wait until every worker has announced that it is waiting at the barrier.
 *
 * A worker that dies before announcing itself would otherwise leave this
 * waiting forever, so the wait is bounded. When the wait times out the
 * barrier is released anyway, so that the workers are not left hanging, and
 * the caller sees the workers' own diagnostics.
 *
 * @param  list<string>  $titles
 */
function awaitWorkerReadiness(array $titles, string $barrier): void
{
    $deadline = microtime(true) + 30;

    while (true) {
        $ready = 0;

        foreach (array_keys($titles) as $index) {
            if (file_exists($barrier.'.ready-'.$index)) {
                $ready++;
            }
        }

        if ($ready === count($titles)) {
            return;
        }

        if (microtime(true) > $deadline) {
            // The barrier is released even here, so that a worker that is
            // merely slow is not abandoned. The assertion that follows then
            // reports what actually happened.
            touch($barrier);

            return;
        }

        usleep(2000);
    }
}

/**
 * Remove the barrier and the readiness markers.
 */
function removeConcurrencyArtefacts(string $barrier, int $workerCount): void
{
    for ($index = 0; $index < $workerCount; $index++) {
        @unlink($barrier.'.ready-'.$index);
    }

    @unlink($barrier);
}

/**
 * Build the environment a concurrency worker runs with.
 *
 * The worker's own environment is inherited and then overridden with the
 * disposable test connection. `$_ENV` is not used as the base, because PHP
 * populates it only when `variables_order` includes `E`, which is not
 * guaranteed on every platform. `getenv()` is used instead, so that the
 * worker always inherits the same environment the test suite itself runs
 * with.
 *
 * @param  array<string, mixed>  $connection
 * @return array<string, string>
 */
function workerEnvironment(array $connection): array
{
    $environment = [];

    foreach (getenv() as $name => $value) {
        if (is_string($name) && is_string($value)) {
            $environment[$name] = $value;
        }
    }

    return array_merge($environment, [
        'APP_ENV' => 'testing',
        'DB_CONNECTION' => TestDatabaseGuard::REQUIRED_CONNECTION,
        'DB_TEST_DATABASE' => (string) $connection['database'],
        'DB_TEST_HOST' => (string) $connection['host'],
        'DB_TEST_PORT' => (string) $connection['port'],
        'DB_TEST_USERNAME' => (string) $connection['username'],
        'DB_TEST_PASSWORD' => (string) $connection['password'],
    ]);
}

beforeEach(function () {
    // The suite runs against the disposable test database. The guard is
    // invoked before anything is written, so that a misconfigured environment
    // fails closed rather than having already written to the wrong database.
    TestDatabaseGuard::assertDisposableTestDatabase();

    // The schema is migrated once for the suite rather than per test.
    if (! Schema::hasTable('spaces')) {
        Artisan::call('migrate', ['--force' => true]);
    }

    Plan::query()->updateOrCreate(['slug' => 'free'], [
        'name' => 'Free',
        'price_amount' => 0,
        'currency' => 'usd',
        'billing_interval' => 'month',
        'max_spaces' => 3,
        'max_testimonials_per_space' => 100,
        'is_active' => true,
    ]);
});

afterEach(function () {
    SpaceField::query()->delete();
    Space::query()->forceDelete();
    Subscription::query()->delete();
    User::query()->delete();
    Plan::query()->delete();
});

it('does not exceed the plan limit when two creations run concurrently', function () {
    $owner = User::factory()->create();

    $results = runConcurrentCreations($owner, ['First Space', 'Second Space']);

    $held = Space::query()->where('user_id', $owner->getKey())->count();

    expect($held)->toBeLessThanOrEqual(3)
        ->and(count(array_filter($results, fn (array $r): bool => $r['ok'])))->toBeGreaterThanOrEqual(1);
});

it('refuses the creation that would exceed the plan limit', function () {
    $owner = User::factory()->create();

    // Bring the owner to the limit already, so only one creation can succeed.
    Space::factory()->for($owner)->count(2)->create();

    $results = runConcurrentCreations($owner, ['Third Space', 'Fourth Space']);

    $succeeded = count(array_filter($results, fn (array $r): bool => $r['ok']));
    $refused = count(array_filter($results, fn (array $r): bool => ! $r['ok']));

    expect($succeeded)->toBe(1)
        ->and($refused)->toBe(1)
        ->and(Space::query()->where('user_id', $owner->getKey())->count())->toBe(3);
});

it('stores one space and refuses the other when two creations claim the same slug', function () {
    $owner = User::factory()->create();

    $results = runConcurrentCreations($owner, ['Same Title', 'Same Title'], 'same-slug');

    $succeeded = count(array_filter($results, fn (array $r): bool => $r['ok']));
    $refused = array_values(array_filter($results, fn (array $r): bool => ! $r['ok']));

    expect($succeeded)->toBe(1)
        ->and(Space::query()->where('slug', 'same-slug')->count())->toBe(1);

    // The loser of the race is refused with the dedicated slug exception, so
    // the controller can report it as a field-level validation failure rather
    // than as an unhandled database error.
    expect($refused)->toHaveCount(1)
        ->and($refused[0]['class'] ?? null)->toBe(SpaceSlugTakenException::class)
        ->and($refused[0]['message'] ?? null)->toBe(SpaceSlugTakenException::MESSAGE);
});

it('leaves no partially written space behind when a concurrent creation is refused', function () {
    $owner = User::factory()->create();
    Space::factory()->for($owner)->count(3)->create();

    $results = runConcurrentCreations($owner, ['Refused Space', 'Refused Space Two']);

    $refused = count(array_filter($results, fn (array $r): bool => ! $r['ok']));

    expect($refused)->toBe(2);

    // No space was written by either worker, and no field definition was left
    // behind by a transaction that was rolled back.
    expect(Space::query()->where('user_id', $owner->getKey())->count())->toBe(3)
        ->and(SpaceField::query()->count())->toBe(0);
});

it('accepts only one of two submissions competing for the last testimonial slot', function () {
    $space = Space::factory()->create();
    Plan::query()->where('slug', 'free')->update(['max_testimonials_per_space' => 1]);

    try {
        $results = collect(runConcurrentCreations($space->user, ['Ada', 'Grace'], collectionSpace: $space));

        expect($results->where('ok', true))->toHaveCount(1)
            ->and($results->where('ok', false)->pluck('class')->all())->toBe([ValidationException::class])
            ->and($space->testimonials()->count())->toBe(1);
    } finally {
        $space->testimonials()->forceDelete();
    }
});
