<?php

namespace App\Http\Controllers\Space;

use App\Actions\Space\CreateSpaceAction;
use App\Exceptions\SpaceQuotaExceededException;
use App\Exceptions\SpaceSlugTakenException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Space\StoreSpaceRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SpaceCreateController extends Controller
{
    /**
     * Show the form for creating a space.
     */
    public function create(): Response
    {
        return Inertia::render('spaces/create');
    }

    /**
     * Store a newly created space.
     */
    public function store(StoreSpaceRequest $request, CreateSpaceAction $createSpace): RedirectResponse
    {
        $owner = $request->user();

        try {
            $space = $createSpace->execute($owner, [
                'title' => $request->validated('title'),
                'subtitle' => $request->validated('subtitle'),
                'prompt' => $request->validated('prompt'),
                'slug' => $request->validated('slug'),
            ]);
        } catch (SpaceQuotaExceededException $exception) {
            // The limit is enforced inside the transaction that creates the
            // space, so the refusal arrives after the form has validated. It is
            // a refusal to create rather than a server fault, so it is
            // reported against the form the owner is looking at.
            return back()
                ->withErrors(['title' => $exception->getMessage()])
                ->withInput();
        } catch (SpaceSlugTakenException $exception) {
            // The slug was taken between the form's uniqueness check and the
            // write. It is reported against the slug field, where the owner
            // can act on it.
            return back()
                ->withErrors(['slug' => $exception->getMessage()])
                ->withInput();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Space created.')]);

        // The redirect goes to the new space's edit form, not to the space
        // list and not to the space's public page. This is intentional.
        //
        // A space is created with a title, an optional slug and nothing else:
        // its fields, its theme and its respondent-facing wording are all set
        // afterwards. Sending the owner straight to the edit form puts them
        // on the one screen where the rest of the space can be configured,
        // instead of leaving them on a list page where the next step is not
        // obvious.
        //
        // The public page is deliberately not the destination either: a newly
        // created space has no published content yet, so its public page would
        // show an empty collection. The owner is still inside the private
        // management surface at this point.
        return to_route('spaces.edit', $space);
    }
}
