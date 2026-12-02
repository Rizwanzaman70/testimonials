<?php

namespace App\Models\Concerns;

use App\Enums\SpaceStatus;
use Illuminate\Database\Eloquent\Builder;

/**
 * The canonical public visibility predicate.
 *
 * A testimonial is publicly visible only when all six conditions hold: consent was
 * granted, consent has not been withdrawn, the testimonial is selected for the Wall
 * of Love, the testimonial is not hidden, the testimonial is not deleted, and its
 * parent space is active and not deleted.
 *
 * The parent-space and consent-withdrawal conditions are enforced by the scope
 * itself so that a caller cannot omit them. The not-deleted condition is checked
 * explicitly as well, so the predicate still holds when the caller has asked for
 * trashed rows through `withTrashed()`.
 */
trait PubliclyVisible
{
    /**
     * Scope the query to publicly visible testimonials.
     *
     * @param  Builder<$this>  $query
     */
    public function scopePubliclyVisible(Builder $query): void
    {
        $query
            ->whereNotNull('consented_at')
            ->whereNull('consent_withdrawn_at')
            ->where('is_wall_of_love', true)
            ->where('is_hidden', false)
            ->whereNull('deleted_at')
            ->whereHas('space', fn (Builder $space) => $space
                ->where('status', SpaceStatus::Active)
                ->whereNull('deleted_at')
            );
    }
}
