<?php

namespace App\Actions\Space;

use App\Exceptions\SpaceSlugTakenException;
use App\Models\Space;
use App\Support\SpaceSlugConstraint;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class UpdateSpaceAction
{
    /**
     * Update the editable attributes of a space.
     *
     * Only the title, the subtitle, the prompt and the slug are written. The
     * public identifier is left alone — the model restores it on every save
     * regardless — and the respondent field definitions are never touched, so
     * an edit cannot duplicate or reorder them.
     *
     * @param  array{title: string, subtitle?: string|null, prompt?: string|null, slug: string}  $attributes
     */
    public function execute(Space $space, array $attributes): Space
    {
        try {
            return DB::transaction(function () use ($space, $attributes): Space {
                $locked = Space::query()->lockForUpdate()->findOrFail($space->id);
                $locked->fill([
                    'title' => $attributes['title'],
                    'subtitle' => $attributes['subtitle'] ?? null,
                    'prompt' => $attributes['prompt'] ?? null,
                    'slug' => $attributes['slug'],
                ]);
                $locked->save();

                return $locked;
            });
        } catch (UniqueConstraintViolationException $exception) {
            // The request checked the slug for uniqueness before the write, but
            // a concurrent edit can take the slug in between. The loser of that
            // race is told the slug is taken, in the same terms as any other
            // conflict.
            if (SpaceSlugConstraint::isSlugViolation($exception)) {
                throw SpaceSlugTakenException::make($attributes['slug']);
            }

            throw $exception;
        }
    }
}
