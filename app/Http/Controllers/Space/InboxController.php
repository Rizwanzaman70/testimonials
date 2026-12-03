<?php

namespace App\Http\Controllers\Space;

use App\Actions\Space\ManageTestimonialAction;
use App\Enums\FieldType;
use App\Enums\SpaceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Space\InboxIndexRequest;
use App\Http\Requests\Space\ManageTestimonialRequest;
use App\Models\Space;
use App\Models\Testimonial;
use App\Models\TestimonialValue;
use App\Services\RetentionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InboxController extends Controller
{
    public function index(InboxIndexRequest $request, Space $space, RetentionService $retention): Response|RedirectResponse
    {
        abort_unless($space->status === SpaceStatus::Active, 404);

        $filter = $request->validated('filter', 'all');
        $search = $request->validated('search') ?? '';
        $query = $space->testimonials()->with('testimonialValues.spaceField');

        match ($filter) {
            'visible' => $query->where('is_hidden', false),
            'hidden' => $query->where('is_hidden', true),
            'favourites' => $query->where('is_favourite', true),
            'wall-of-love' => $query->where('is_wall_of_love', true),
            'deleted' => $query->onlyTrashed()->where('deleted_at', '>', ManageTestimonialAction::recoveryCutoff()),
            default => null,
        };

        if ($search !== '') {
            $pattern = '%'.addcslashes($search, '\\%_').'%';
            $query->where(function (Builder $matches) use ($pattern): void {
                $matches->whereLike('name', $pattern)
                    ->orWhereLike('email', $pattern)
                    ->orWhereLike('text', $pattern);
            });
        }

        $testimonials = $query->latest()->orderByDesc('id')->paginate(12);
        if ($testimonials->currentPage() > $testimonials->lastPage()) {
            return to_route('spaces.inbox', [
                'space' => $space,
                'filter' => $filter,
                'search' => $search,
                'page' => $testimonials->lastPage(),
            ]);
        }

        return Inertia::render('spaces/inbox', [
            'space' => ['id' => $space->id, 'title' => $space->title],
            'filter' => $filter,
            'search' => $search,
            'testimonials' => $testimonials->through(fn (Testimonial $testimonial): array => $this->present($space, $testimonial, $retention)),
        ]);
    }

    public function update(ManageTestimonialRequest $request, Space $space, string $testimonial, ManageTestimonialAction $action): RedirectResponse
    {
        $action->execute($space, $this->recordId($testimonial), $request->validated());

        return back(fallback: route('spaces.inbox', $space));
    }

    public function photo(Space $space, string $testimonial, string $value): StreamedResponse
    {
        abort_unless($space->status === SpaceStatus::Active, 404);

        $record = $space->testimonials()->withTrashed()->findOrFail($this->recordId($testimonial));
        abort_if($record->deleted_at?->lte(RetentionService::cutoff()), 404);
        $answer = $record->testimonialValues()->with('spaceField')->findOrFail($this->recordId($value));
        $path = $answer->value;
        abort_unless(
            $answer->spaceField?->field_type === FieldType::Image
                && is_string($path)
                && preg_match('#\Atestimonial-avatars/[a-f0-9-]{36}\.png\z#', $path)
                && Storage::disk('local')->exists($path),
            404,
        );

        return Storage::disk('local')->response($path, 'testimonial-photo.png', [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function recordId(string $value): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($id === false, 404);

        return $id;
    }

    /** @return array<string, mixed> */
    private function present(Space $space, Testimonial $testimonial, RetentionService $retention): array
    {
        return [
            ...$testimonial->only([
                'id', 'name', 'email', 'text', 'rating', 'is_favourite', 'is_wall_of_love', 'is_hidden',
            ]),
            'created_at' => $testimonial->created_at?->toISOString(),
            'updated_at' => $testimonial->updated_at?->toISOString(),
            'deleted_at' => $testimonial->deleted_at?->toISOString(),
            'purgeImpact' => $testimonial->trashed() ? $retention->testimonialImpact($testimonial) : null,
            'consented_at' => $testimonial->consented_at?->toISOString(),
            'consent_withdrawn_at' => $testimonial->consent_withdrawn_at?->toISOString(),
            'answers' => $testimonial->testimonialValues
                ->sortBy(fn (TestimonialValue $answer) => $answer->spaceField?->display_order)
                ->values()
                ->map(fn (TestimonialValue $answer): array => $this->presentAnswer($space, $testimonial, $answer)),
        ];
    }

    /** @return array{id: int, label: string|null, text: string|null, image_url: string|null} */
    private function presentAnswer(Space $space, Testimonial $testimonial, TestimonialValue $answer): array
    {
        $image = $answer->spaceField?->field_type === FieldType::Image;
        $value = $answer->value;

        if ($answer->spaceField?->field_type === FieldType::SocialProfile && $value !== null) {
            $profile = json_decode($value, true);
            if (is_array($profile)) {
                $value = implode(' · ', array_filter($profile, 'is_string'));
            }
        }

        return [
            'id' => $answer->id,
            'label' => $answer->spaceField?->label,
            'text' => $image ? null : $value,
            'image_url' => $image && $value !== null ? route('spaces.inbox.photo', [$space, $testimonial, $answer]) : null,
        ];
    }
}
