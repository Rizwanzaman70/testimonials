<?php

namespace App\Http\Controllers\Space;

use App\Actions\Space\UpdateSpaceAction;
use App\Exceptions\SpaceSlugTakenException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Space\UpdateSpaceRequest;
use App\Models\Space;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SpaceEditController extends Controller
{
    /**
     * Show the form for editing a space.
     */
    public function edit(Space $space): Response
    {
        $this->authorize('update', $space);

        return Inertia::render('spaces/edit', [
            'space' => [
                'id' => $space->getKey(),
                'title' => $space->title,
                'subtitle' => $space->subtitle,
                'prompt' => $space->prompt,
                'slug' => $space->slug,
            ],
        ]);
    }

    /**
     * Update the space.
     */
    public function update(UpdateSpaceRequest $request, Space $space, UpdateSpaceAction $updateSpace): RedirectResponse
    {
        $this->authorize('update', $space);

        try {
            $updateSpace->execute($space, [
                'title' => $request->validated('title'),
                'subtitle' => $request->validated('subtitle'),
                'prompt' => $request->validated('prompt'),
                'slug' => $request->validated('slug'),
            ]);
        } catch (SpaceSlugTakenException $exception) {
            // The slug was taken between the form's uniqueness check and the
            // write. It is reported against the slug field, where the owner
            // can act on it.
            return back()
                ->withErrors(['slug' => $exception->getMessage()])
                ->withInput();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Space updated.')]);

        return to_route('spaces.index');
    }
}
