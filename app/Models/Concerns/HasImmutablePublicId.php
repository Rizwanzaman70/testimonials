<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Gives a model a server-generated, immutable public identifier.
 *
 * The identifier is generated once, on creation, and is never writable
 * afterwards. Two mechanisms enforce that, and they defend against different
 * things:
 *
 * 1. The identifier is **not mass-assignable**. A `create()` or `update()` call
 *    that passes the identifier in its payload has it silently discarded, so no
 *    request can choose it.
 * 2. The identifier is **restored on every save**. Assigning to the attribute
 *    directly and then calling `save()` would otherwise persist the new value,
 *    because Eloquent's dirty-checking has no notion of "immutable". The
 *    `saving` hook puts the original value back, so the write is a no-op
 *    rather than a silent rewrite.
 *
 * **The enforcement boundary.** These two mechanisms are application-layer
 * guarantees. They hold for every path that goes through Eloquent: mass
 * assignment, direct attribute assignment, `fill()`, `forceFill()`, and the
 * model's own methods. They do **not** hold for a raw database update — a
 * `DB::table(...)->update(...)`, a `DB::statement(...)`, a migration, a
 * console command using the query builder, or any other write that bypasses
 * the model. Nothing in the database schema prevents such a write, because a
 * `char(26)` column cannot carry a "never changes" constraint.
 *
 * That boundary is stated rather than hidden. The guarantee the schema does
 * provide is uniqueness: the column carries a unique index, so a raw update
 * still cannot produce a duplicate identifier.
 *
 * @phpstan-require-extends Model
 */
trait HasImmutablePublicId
{
    /**
     * Generate the identifier on creation and restore it on every save.
     */
    protected static function bootHasImmutablePublicId(): void
    {
        static::creating(function (self $model): void {
            $model->setAttribute($model->publicIdColumn(), $model->generatePublicId());
        });

        static::saving(function (self $model): void {
            if (! $model->exists) {
                return;
            }

            $original = $model->getOriginal($model->publicIdColumn());

            if ($original === null) {
                return;
            }

            $model->setAttribute($model->publicIdColumn(), $original);
        });
    }

    /**
     * The name of the column that carries the public identifier.
     */
    public function publicIdColumn(): string
    {
        return 'public_id';
    }

    /**
     * The public identifier of the model.
     */
    public function publicId(): string
    {
        return (string) $this->getAttribute($this->publicIdColumn());
    }

    /**
     * Generate an identifier that is not already taken.
     *
     * A ULID is a lexicographically sortable 26-character identifier with 80
     * bits of randomness, so a collision is extraordinarily unlikely. It is
     * still handled rather than assumed away: the generator retries, and the
     * unique index is the final backstop.
     */
    protected function generatePublicId(): string
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $candidate = (string) Str::ulid();

            if (! $this->publicIdIsTaken($candidate)) {
                return $candidate;
            }
        }

        throw new \RuntimeException(sprintf(
            'Unable to generate a unique public identifier for %s after 5 attempts.',
            static::class,
        ));
    }

    /**
     * Determine whether an identifier is already in use.
     */
    protected function publicIdIsTaken(string $candidate): bool
    {
        $column = $this->publicIdColumn();

        return static::query()
            ->where($column, $candidate)
            ->exists();
    }

    /**
     * Scope the query to a single public identifier.
     *
     * @param  Builder<$this>  $query
     */
    public function scopeWherePublicId(Builder $query, string $publicId): void
    {
        $query->where($this->publicIdColumn(), $publicId);
    }
}
