<?php

namespace App\Models\Concerns;

use App\Models\Space;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Resolves ownership for models that hang off a space.
 *
 * The system records ownership in exactly one place — `spaces.user_id` — so every
 * child record inherits ownership through its associated space rather than
 * carrying a duplicated user column. This concern exposes the single shared
 * mechanism that restricts a query to one account's records.
 */
trait BelongsToUserThroughSpace
{
    /**
     * Scope the query to records owned by the given user.
     *
     * @param  Builder<$this>  $query
     */
    public function scopeOwnedBy(Builder $query, User $user): void
    {
        $query->whereHas($this->spaceRelationName(), fn (Builder $space) => $space
            ->where('user_id', $user->getKey())
        );
    }

    /**
     * The name of the space relationship ownership is resolved through.
     */
    protected function spaceRelationName(): string
    {
        return 'space';
    }

    /**
     * The space this record belongs to.
     *
     * @return BelongsTo<Space, $this>
     */
    public function space(): BelongsTo
    {
        return $this->belongsTo(Space::class);
    }
}
