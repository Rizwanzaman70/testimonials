<?php

namespace App\Http\Controllers\Space;

use App\Actions\Space\UpdateCollectionSettingsAction;
use App\Enums\FieldLifecycle;
use App\Http\Controllers\Controller;
use App\Http\Requests\Space\UpdateCollectionSettingsRequest;
use App\Models\Space;
use App\Models\SpaceField;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CollectionSettingsController extends Controller
{
    public function edit(Space $space): Response
    {
        $this->authorize('update', $space);

        return Inertia::render('spaces/collection-settings', [
            'space' => $space->only('id', 'title', 'subtitle', 'prompt', 'rating_enabled'),
            'theme' => $space->collectionTheme(),
            'themes' => config('testimonials.themes'),
            'fields' => $space->spaceFields()->orderBy('display_order')->orderBy('id')->get()
                ->map(fn (SpaceField $field) => [
                    'id' => $field->id,
                    'label' => $field->label,
                    'type' => $field->field_type->value,
                    'mode' => $field->mode->value,
                    'is_predefined' => $field->is_predefined,
                    'is_public_displayable' => $field->is_public_displayable,
                    'retired' => $field->lifecycle === FieldLifecycle::Retired,
                ]),
            'disclosure' => config('testimonials.disclosure.versions.'.config('testimonials.disclosure.current_version')),
            'maxSocialProfiles' => config('testimonials.collection.max_social_profiles'),
            'maxLabelLength' => config('testimonials.fields.max_label_length'),
            'maxCustomFields' => config('testimonials.fields.max_custom_fields_per_space'),
        ]);
    }

    public function update(UpdateCollectionSettingsRequest $request, Space $space, UpdateCollectionSettingsAction $update): RedirectResponse
    {
        $update->execute($space, $request->validated('theme'), $request->boolean('rating_enabled'), $request->validated('fields'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Collection settings saved.')]);

        return to_route('spaces.collection-settings.edit', $space);
    }
}
