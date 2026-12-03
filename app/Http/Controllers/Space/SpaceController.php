<?php

namespace App\Http\Controllers\Space;

use App\Enums\SpaceStatus;
use App\Http\Controllers\Controller;
use App\Models\Space;
use App\Services\RetentionService;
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
    public function index(Request $request, RetentionService $retention): Response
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

        $archived = $owner->spaces()->where('status', SpaceStatus::Archived)->orderBy('title')->get();
        $deleted = $owner->spaces()->onlyTrashed()->where('deleted_at', '>', RetentionService::cutoff())->orderByDesc('deleted_at')->get();

        return Inertia::render('spaces/index', [
            'spaces' => $spaces,
            'archivedCount' => $archivedCount,
            'activeImpacts' => $owner->activeSpaces()->get()->mapWithKeys(fn (Space $space) => [$space->id => $retention->spaceImpact($space)]),
            'archived' => $archived->map(fn (Space $space): array => [
                'id' => $space->id, 'title' => $space->title,
                'impact' => $retention->spaceImpact($space),
            ]),
            'deleted' => $deleted->map(fn (Space $space): array => [
                'id' => $space->id, 'title' => $space->title,
                'status' => $space->status->value,
                'deletedAt' => $space->deleted_at?->toISOString(),
                'impact' => $retention->spaceImpact($space),
            ]),
            'recoveryDays' => (int) config('testimonials.retention.recovery_days'),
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
}
