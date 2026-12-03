<?php

namespace App\Http\Controllers\Space;

use App\Enums\SpaceStatus;
use App\Http\Controllers\Controller;
use App\Models\Space;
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

        $spaces = Space::query()
            ->where('user_id', $owner->getKey())
            ->where('status', SpaceStatus::Active)
            ->orderBy('title')
            ->get()
            ->map(fn (Space $space): array => [
                'id' => $space->getKey(),
                'title' => $space->title,
                'subtitle' => $space->subtitle,
                'slug' => $space->slug,
                'public_url' => $space->slug === null ? null : $this->publicUrl($space->slug),
                'status' => $space->status->value,
                'can_visit' => false,
            ]);

        $archivedCount = Space::query()
            ->where('user_id', $owner->getKey())
            ->where('status', SpaceStatus::Archived)
            ->count();

        return Inertia::render('spaces/index', [
            'spaces' => $spaces,
            'archivedCount' => $archivedCount,
        ]);
    }

    /**
     * The public collection address of a space.
     *
     * The route itself belongs to the collection capability and does not exist
     * yet, so the address is composed from the application URL rather than
     * generated. That keeps the card's address correct the moment the route
     * lands.
     */
    private function publicUrl(string $slug): string
    {
        return rtrim(config('app.url'), '/').'/s/'.$slug;
    }
}
