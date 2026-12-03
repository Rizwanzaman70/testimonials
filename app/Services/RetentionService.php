<?php

namespace App\Services;

use App\Enums\FieldType;
use App\Models\AssetCleanupTask;
use App\Models\Space;
use App\Models\Testimonial;
use App\Models\TestimonialValue;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class RetentionService
{
    public static function cutoff(): CarbonInterface
    {
        return now()->subDays((int) config('testimonials.retention.recovery_days'));
    }

    /** @return array{testimonials: int, answers: int, embeds: int, fields: int, assets: int} */
    public function spaceImpact(Space $space): array
    {
        return [
            'testimonials' => $space->testimonials()->withTrashed()->count(),
            'answers' => $space->testimonialValues()->count(),
            'embeds' => $space->embeds()->count(),
            'fields' => $space->spaceFields()->count(),
            'assets' => count($this->paths(TestimonialValue::query()->where('space_id', $space->id))),
        ];
    }

    /** @return array{testimonials: int, answers: int, embeds: int, fields: int, assets: int} */
    public function testimonialImpact(Testimonial $testimonial): array
    {
        return [
            'testimonials' => 1,
            'answers' => $testimonial->testimonialValues()->count(),
            'embeds' => 0,
            'fields' => 0,
            'assets' => count($this->paths(TestimonialValue::query()->where('testimonial_id', $testimonial->id))),
        ];
    }

    /**
     * The caller holds the parent lock inside the same transaction. Store the
     * cleanup rows before deleting records, so either both commit or neither.
     *
     * @param  array<string, int>|null  $confirmedImpact
     */
    public function purgeSpace(Space $space, ?array $confirmedImpact = null): void
    {
        $this->checkImpact($confirmedImpact, $this->spaceImpact($space));
        $this->enqueue($this->paths(TestimonialValue::query()->where('space_id', $space->id)));
        // Both active and soft-deleted testimonials must be removed first.
        // Their answers cascade; the Space then cascades fields and embeds.
        Testimonial::withTrashed()->where('space_id', $space->id)->forceDelete();
        if (! $space->forceDelete()) {
            throw new RuntimeException('Space purge failed.');
        }
    }

    /** @param array<string, int>|null $confirmedImpact */
    public function purgeTestimonial(Testimonial $testimonial, ?array $confirmedImpact = null): void
    {
        $this->checkImpact($confirmedImpact, $this->testimonialImpact($testimonial));
        $this->enqueue($this->paths(TestimonialValue::query()->where('testimonial_id', $testimonial->id)));
        if (! $testimonial->forceDelete()) {
            throw new RuntimeException('Testimonial purge failed.');
        }
    }

    public function purgeAccount(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);
            foreach ($locked->spaces()->withTrashed()->lockForUpdate()->get() as $space) {
                $this->purgeSpace($space);
            }

            if (! $locked->delete()) {
                throw new RuntimeException('Account purge failed.');
            }
        });
    }

    /**
     * @param  array<string, int>|null  $confirmed
     * @param  array<string, int>  $actual
     */
    private function checkImpact(?array $confirmed, array $actual): void
    {
        if ($confirmed === null) {
            return;
        }

        foreach ($actual as $key => $count) {
            if (! array_key_exists($key, $confirmed) || (int) $confirmed[$key] !== $count) {
                throw ValidationException::withMessages(['operation' => 'The deletion impact changed. Refresh and confirm the updated counts.']);
            }
        }
    }

    /**
     * @param  Builder<TestimonialValue>  $query
     * @return list<string>
     */
    private function paths(Builder $query): array
    {
        $paths = [];
        foreach ($query->whereHas('spaceField', fn ($field) => $field->where('field_type', FieldType::Image))->get(['value']) as $answer) {
            $value = $answer->value;
            if ($value !== null && $this->managedPath($value)) {
                $paths[] = $value;
            }
        }

        return array_values(array_unique($paths));
    }

    /** @param list<string> $paths */
    private function enqueue(array $paths): void
    {
        foreach ($paths as $path) {
            AssetCleanupTask::query()->create(['path' => $path, 'next_attempt_at' => now()]);
        }
    }

    private function managedPath(string $path): bool
    {
        return preg_match('#\Atestimonial-avatars/[a-f0-9-]{36}\.png\z#', $path) === 1;
    }

    public function purgeExpired(): void
    {
        $cutoff = self::cutoff();

        Space::onlyTrashed()->where('deleted_at', '<=', $cutoff)->chunkById(100, function ($spaces) use ($cutoff): void {
            foreach ($spaces as $space) {
                DB::transaction(function () use ($space, $cutoff): void {
                    $locked = Space::onlyTrashed()->where('deleted_at', '<=', $cutoff)->lockForUpdate()->find($space->id);
                    if ($locked !== null) {
                        $this->purgeSpace($locked);
                    }
                });
            }
        });

        Testimonial::onlyTrashed()->where('deleted_at', '<=', $cutoff)->chunkById(100, function ($testimonials) use ($cutoff): void {
            foreach ($testimonials as $testimonial) {
                DB::transaction(function () use ($testimonial, $cutoff): void {
                    $space = Space::withTrashed()->lockForUpdate()->find($testimonial->space_id);
                    if ($space === null) {
                        return;
                    }

                    $locked = $space->testimonials()->onlyTrashed()->where('deleted_at', '<=', $cutoff)->lockForUpdate()->find($testimonial->id);
                    if ($locked !== null) {
                        $this->purgeTestimonial($locked);
                    }
                });
            }
        });
    }

    /**
     * Cleanup runs separately from relational deletion. Holding a task lock
     * prevents competing workers processing one row concurrently. If a process
     * dies after deleting a file, the next attempt safely sees it absent.
     */
    public function cleanupDue(): int
    {
        $failures = 0;
        AssetCleanupTask::query()->whereNull('completed_at')->where('next_attempt_at', '<=', now())
            ->chunkById(100, function ($tasks) use (&$failures): void {
                foreach ($tasks as $task) {
                    $failed = DB::transaction(function () use ($task): bool {
                        $locked = AssetCleanupTask::query()->whereNull('completed_at')
                            ->where('next_attempt_at', '<=', now())->lockForUpdate()->find($task->id);

                        if ($locked === null) {
                            return false;
                        }

                        try {
                            if (! $this->managedPath($locked->path)) {
                                throw new RuntimeException('Invalid managed asset path.');
                            }

                            if (! TestimonialValue::query()->where('value', $locked->path)
                                ->whereHas('spaceField', fn ($field) => $field->where('field_type', FieldType::Image))->exists()) {
                                $disk = Storage::disk('local');
                                if ($disk->exists($locked->path) && ! $disk->delete($locked->path)) {
                                    throw new RuntimeException('Asset deletion failed.');
                                }
                            }

                            $locked->update(['completed_at' => now(), 'last_error' => null]);

                            return false;
                        } catch (Throwable $exception) {
                            $attempts = $locked->attempts + 1;
                            $locked->update([
                                'attempts' => $attempts,
                                'next_attempt_at' => now()->addMinutes(min(1440, 2 ** min($attempts, 10))),
                                'last_error' => $exception::class,
                            ]);

                            Log::warning('Asset cleanup requires retry.', ['task_id' => $locked->id, 'attempts' => $attempts]);

                            return true;
                        }
                    });

                    if ($failed) {
                        $failures++;
                    }
                }
            });

        return $failures;
    }
}
