<?php

namespace App\Http\Controllers\Space;

use App\Enums\FieldType;
use App\Enums\SpaceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Space\SaveEmbedRequest;
use App\Models\Embed;
use App\Models\EmbedFieldVisibility;
use App\Models\Space;
use App\Models\SpaceField;
use App\Models\TestimonialValue;
use App\Services\PublicTestimonialPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmbedController extends Controller
{
    public function index(Space $space): Response
    {
        $this->authorize('view', $space);
        abort_unless($space->status === SpaceStatus::Active, 404);

        return Inertia::render('spaces/embed', [
            'space' => $space->only('id', 'title'),
            'embeds' => $space->embeds()->orderBy('id')->get()->map(fn (Embed $embed): array => [
                'id' => $embed->id,
                ...$this->settings($embed),
                'fields' => $this->fields($embed),
                'publicUrl' => route('widget.show', $embed->public_id),
                'code' => '<script src="'.e(asset('embed.js')).'" data-widget-id="'.e($embed->public_id).'" async></script>',
                'updateUrl' => route('spaces.embeds.update', [$space, $embed]),
                'deleteUrl' => route('spaces.embeds.destroy', [$space, $embed]),
            ]),
            'fields' => $space->spaceFields()->orderBy('display_order')->orderBy('id')->get()
                ->filter(fn (SpaceField $field): bool => $field->isEligibleForPublicDisplay() && $field->field_type !== FieldType::Email)
                ->map(fn (SpaceField $field): array => ['id' => $field->id, 'label' => $field->label])->values(),
            'storeUrl' => route('spaces.embeds.store', $space),
            'previewUrl' => route('spaces.widget-preview', $space),
            'defaults' => [
                'name' => 'New widget',
                'layout' => 'masonry',
                'theme_mode' => 'light',
                'background_color' => '#ffffff',
                'animation_enabled' => false,
                'spacing_preset' => 'comfortable',
                'card_style' => 'elevated',
                'item_limit' => config('testimonials.embeds.item_limit.default'),
                'show_rating' => false,
                'fields' => [],
            ],
        ]);
    }

    public function store(SaveEmbedRequest $request, Space $space): RedirectResponse
    {
        $this->save($request, $space, null);

        return $this->saved($space);
    }

    public function update(SaveEmbedRequest $request, Space $space, Embed $embed): RedirectResponse
    {
        $this->save($request, $space, $embed);

        return $this->saved($space);
    }

    public function destroy(Space $space, Embed $embed): RedirectResponse
    {
        $this->authorize('update', $space);

        DB::transaction(function () use ($space, $embed): void {
            $locked = Space::query()->lockForUpdate()->findOrFail($space->id);
            abort_unless($locked->status === SpaceStatus::Active, 404);
            $locked->embeds()->findOrFail($embed->id)->delete();
        });

        return $this->saved($space);
    }

    public function preview(SaveEmbedRequest $request, Space $space, PublicTestimonialPresenter $presenter): Response
    {
        abort_unless($space->status === SpaceStatus::Active, 404);
        $ids = $this->selectedFields($space, $request);

        return $this->renderWidget($space, $request->validated(), $ids, $presenter,
            fn (TestimonialValue $answer): string => route('spaces.inbox.photo', [$space, $answer->testimonial_id, $answer->id]),
        );
    }

    public function show(string $publicId, PublicTestimonialPresenter $presenter): Response
    {
        $embed = $this->activeEmbed($publicId);
        $space = $embed->space;
        abort_unless($space instanceof Space, 404);

        return $this->renderWidget($space, $this->settings($embed), $this->fields($embed), $presenter,
            fn (TestimonialValue $answer): string => route('widget.photo', [$embed->public_id, $answer->id]),
        );
    }

    public function photo(string $publicId, string $value, PublicTestimonialPresenter $presenter): StreamedResponse
    {
        $embed = $this->activeEmbed($publicId);
        $space = $embed->space;
        abort_unless($space instanceof Space, 404);

        return $presenter->photo($space, $this->fields($embed), $value);
    }

    private function activeEmbed(string $publicId): Embed
    {
        return Embed::query()->where('public_id', $publicId)
            ->whereHas('space', fn ($query) => $query->where('status', SpaceStatus::Active))
            ->firstOrFail();
    }

    private function save(SaveEmbedRequest $request, Space $space, ?Embed $embed): void
    {
        DB::transaction(function () use ($request, $space, $embed): void {
            $locked = Space::query()->lockForUpdate()->findOrFail($space->id);
            abort_unless($locked->status === SpaceStatus::Active, 404);

            $ids = $this->selectedFields($locked, $request);
            $record = $embed === null ? $locked->embeds()->make() : $locked->embeds()->findOrFail($embed->id);
            $record->fill($request->safe()->except(['fields', 'show_rating']));
            $record->display_options = ['show_rating' => $request->boolean('show_rating')];
            $record->save();

            $record->embedFieldVisibility()->delete();
            foreach ($ids as $id) {
                $record->embedFieldVisibility()->create(['space_field_id' => $id, 'visible' => true]);
            }
        });
    }

    private function saved(Space $space): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Widget settings updated.']);

        return to_route('spaces.embed', $space);
    }

    /** @return list<int> */
    private function selectedFields(Space $space, SaveEmbedRequest $request): array
    {
        $ids = array_values(array_map('intval', $request->validated('fields', [])));
        $eligible = $space->spaceFields()->get()
            ->filter(fn (SpaceField $field): bool => $field->isEligibleForPublicDisplay() && $field->field_type !== FieldType::Email)
            ->map(fn (SpaceField $field): int => $field->id)->all();

        if (array_diff($ids, $eligible) !== []) {
            throw ValidationException::withMessages(['fields' => 'Select only eligible fields from this Space.']);
        }

        return $ids;
    }

    /** @return list<int> */
    private function fields(Embed $embed): array
    {
        return array_values($embed->embedFieldVisibility()->where('visible', true)->get()
            ->map(fn (EmbedFieldVisibility $row): int => $row->space_field_id)->all());
    }

    /** @return array<string, mixed> */
    private function settings(Embed $embed): array
    {
        return [
            'name' => $embed->name,
            'layout' => $embed->layout->value,
            'theme_mode' => $embed->theme_mode->value,
            'background_color' => $embed->background_color,
            'animation_enabled' => $embed->animation_enabled,
            'spacing_preset' => $embed->spacing_preset,
            'card_style' => $embed->card_style,
            'item_limit' => $embed->item_limit,
            'show_rating' => (bool) ($embed->display_options['show_rating'] ?? false),
        ];
    }

    /**
     * @param  array<string, mixed>  $settings
     * @param  list<int>  $ids
     * @param  callable(TestimonialValue): string  $imageUrl
     */
    private function renderWidget(Space $space, array $settings, array $ids, PublicTestimonialPresenter $presenter, callable $imageUrl): Response
    {
        return Inertia::render('public-display/widget', [
            'settings' => [
                'layout' => $settings['layout'],
                'theme_mode' => $settings['theme_mode'],
                'background_color' => $settings['background_color'],
                'animation_enabled' => (bool) $settings['animation_enabled'],
                'spacing_preset' => $settings['spacing_preset'],
                'card_style' => $settings['card_style'],
            ],
            'testimonials' => $presenter->cards($space, $ids, (bool) $settings['show_rating'], $imageUrl, (int) $settings['item_limit']),
        ]);
    }
}
