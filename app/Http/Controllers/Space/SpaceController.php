<?php

namespace App\Http\Controllers\Space;

use App\Enums\SpaceStatus;
use App\Http\Controllers\Controller;
use App\Models\Space;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SpaceController extends Controller
{
    /**
     * Show the spaces the signed-in owner holds.
     *
     * The listing is scoped to the owner, so no space belonging to another
     * account can reach the page. Archived spaces are counted but not listed —
     * they are reachable only once the space lifecycle capability lands.
     */
    public function index(Request $request): Response
    {
        $owner = $request->user();

        $spaces = $owner->activeSpaces()
            ->get()
            ->map(fn (Space $space): array => [
                'id' => $space->getKey(),
                'title' => $space->title,
                'subtitle' => $space->subtitle,
                'slug' => $space->slug,
                'public_url' => $space->slug === null ? null : route('collection.show', ['slug' => $space->slug]),
                'status' => $space->status->value,
                'can_visit' => $space->slug !== null,
            ]);

        $archivedCount = $owner->spaces()
            ->where('status', SpaceStatus::Archived)
            ->count();

        return Inertia::render('spaces/index', [
            'spaces' => $spaces,
            'archivedCount' => $archivedCount,
        ]);
    }

    public function landing(Request $request): RedirectResponse
    {
        $space = $request->user()->activeSpaces()->first(['id']);
        $parameters = $request->query('verified') === '1' ? ['verified' => 1] : [];

        return $space === null
            ? to_route('spaces.index', $parameters)
            : to_route('spaces.dashboard', ['space' => $space, ...$parameters]);
    }

    public function dashboard(Space $space): Response
    {
        return $this->section($space, 'Dashboard');
    }

    public function inbox(Space $space): Response
    {
        return $this->section($space, 'Inbox');
    }

    public function embed(Space $space): Response
    {
        return $this->section($space, 'Embed');
    }

    private function section(Space $space, string $section): Response
    {
        $this->authorize('view', $space);

        abort_unless($space->status === SpaceStatus::Active, 404);

        return Inertia::render('spaces/section', [
            'space' => ['id' => $space->id, 'title' => $space->title],
            'section' => $section,
        ]);
    }
}
