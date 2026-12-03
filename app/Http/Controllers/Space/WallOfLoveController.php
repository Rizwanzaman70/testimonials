<?php

namespace App\Http\Controllers\Space;

use App\Enums\SpaceStatus;
use App\Http\Controllers\Controller;
use App\Models\Space;
use App\Models\SpaceField;
use App\Models\Testimonial;
use App\Models\TestimonialValue;
use App\Services\PublicTestimonialPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WallOfLoveController extends Controller
{
    public function index(Space $space): Response
    {
        $this->authorize('view', $space);
        abort_unless($space->status === SpaceStatus::Active, 404);

        return Inertia::render('spaces/wall-of-love', [
            'space' => $space->only('id', 'title'),
            'publicUrl' => route('wall.show', ['publicId' => $space->public_id]),
            'fields' => $space->spaceFields()->orderBy('display_order')->orderBy('id')->get()
                ->filter(fn (SpaceField $field) => $field->isEligibleForPublicDisplay())
                ->map(fn (SpaceField $field) => [
                    'id' => $field->id,
                    'label' => $field->label,
                    'selected' => $field->show_on_wall,
                ])->values(),
            'selected' => $space->testimonials()->where('is_wall_of_love', true)
                ->orderByDesc('is_favourite')->latest()->orderByDesc('id')
                ->get()->map(fn (Testimonial $testimonial) => [
                    'name' => $testimonial->name,
                    'text' => $testimonial->text,
                    'public' => $testimonial->canBePublished() && ! $testimonial->is_hidden,
                ]),
        ]);
    }

    public function update(Request $request, Space $space): RedirectResponse
    {
        $this->authorize('update', $space);
        $data = $request->validate([
            'fields' => ['present', 'array', 'list', 'max:100'],
            'fields.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);

        DB::transaction(function () use ($space, $data): void {
            $locked = Space::query()->lockForUpdate()->findOrFail($space->id);
            abort_unless($locked->status === SpaceStatus::Active, 404);

            $fields = $locked->spaceFields()->lockForUpdate()->get();
            $ids = array_map('intval', $data['fields']);
            $eligible = $fields->filter(fn (SpaceField $field) => $field->isEligibleForPublicDisplay())->pluck('id')->all();

            if (array_diff($ids, $eligible) !== []) {
                throw ValidationException::withMessages(['fields' => 'Select only publicly eligible fields in this Space.']);
            }

            foreach ($fields as $field) {
                $field->show_on_wall = in_array($field->id, $ids, true);
                $field->save();
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Wall of Love settings saved.']);

        return to_route('spaces.wall-of-love.index', $space);
    }

    public function show(string $publicId, PublicTestimonialPresenter $presenter): Response
    {
        $space = $this->activeSpace($publicId);

        return Inertia::render('public-display/wall', [
            'title' => $space->title,
            'theme' => config('testimonials.themes.'.$space->collectionTheme().'.tokens'),
            'testimonials' => $presenter->cards(
                $space,
                $this->fields($space),
                $space->rating_enabled,
                fn (TestimonialValue $answer) => route('wall.photo', ['publicId' => $space->public_id, 'value' => $answer->id]),
            ),
        ]);
    }

    public function photo(string $publicId, string $value, PublicTestimonialPresenter $presenter): StreamedResponse
    {
        $space = $this->activeSpace($publicId);

        return $presenter->photo($space, $this->fields($space), $value);
    }

    private function activeSpace(string $publicId): Space
    {
        return Space::query()->where('public_id', $publicId)->where('status', SpaceStatus::Active)->firstOrFail();
    }

    /** @return list<int> */
    private function fields(Space $space): array
    {
        return array_values($space->spaceFields()->where('show_on_wall', true)->get(['id'])
            ->map(fn (SpaceField $field): int => $field->id)->all());
    }
}
