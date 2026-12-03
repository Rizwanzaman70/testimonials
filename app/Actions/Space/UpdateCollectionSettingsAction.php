<?php

namespace App\Actions\Space;

use App\Enums\FieldLifecycle;
use App\Enums\FieldType;
use App\Models\Space;
use App\Models\SpaceField;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateCollectionSettingsAction
{
    /** @param list<array{id?: int, label: string, type: string, mode: string, is_public_displayable: bool, retire?: bool}> $fields */
    public function execute(Space $space, string $theme, bool $ratingEnabled, array $fields): void
    {
        DB::transaction(function () use ($space, $theme, $ratingEnabled, $fields): void {
            $locked = Space::query()->lockForUpdate()->findOrFail($space->id);
            $existing = $locked->spaceFields()->orderBy('display_order')->orderBy('id')->get()->keyBy('id');
            $customCount = $existing->where('is_predefined', false)->count();
            $position = 0;

            foreach ($fields as $index => $data) {
                $field = isset($data['id']) ? $existing->pull($data['id']) : $locked->spaceFields()->make();
                if ($field === null || ($field->exists && $field->lifecycle === FieldLifecycle::Retired)) {
                    throw ValidationException::withMessages(["fields.$index.id" => 'Choose an active field from this space.']);
                }

                if ($data['retire'] ?? false) {
                    if (! $field->exists || $field->is_predefined) {
                        throw ValidationException::withMessages(["fields.$index.retire" => 'Only saved custom fields can be retired.']);
                    }
                    $field->update(['lifecycle' => FieldLifecycle::Retired]);

                    continue;
                }

                if (! $field->exists && ++$customCount > config('testimonials.fields.max_custom_fields_per_space')) {
                    throw ValidationException::withMessages(['fields' => 'This space has reached its custom field limit.']);
                }

                $type = FieldType::from($data['type']);
                $this->validateType($field, $type, $index);
                $field->fill([
                    'label' => $data['label'],
                    'field_type' => $type,
                    'mode' => $data['mode'],
                    'display_order' => $position++,
                    'is_public_displayable' => $field->exists && $data['is_public_displayable'],
                ]);
                if (! $field->exists) {
                    $field->fill(['is_predefined' => false, 'lifecycle' => FieldLifecycle::Active]);
                }
                $field->save();
            }

            foreach ($existing->where('lifecycle', FieldLifecycle::Active) as $field) {
                $field->update(['display_order' => $position++]);
            }

            $locked->update(['theme' => $theme, 'rating_enabled' => $ratingEnabled]);
        });
    }

    private function validateType(SpaceField $field, FieldType $type, int $index): void
    {
        if ($field->exists && $field->field_type === $type) {
            return;
        }

        if ($field->is_predefined || ! in_array($type, [FieldType::ShortText, FieldType::LongText, FieldType::Url], true)) {
            throw ValidationException::withMessages(["fields.$index.type" => 'Choose a supported custom field type. Predefined types are fixed.']);
        }

        if (! $field->exists || ! $field->testimonialValues()->exists()) {
            return;
        }

        $widening = match ($field->field_type) {
            FieldType::ShortText => $type === FieldType::LongText,
            FieldType::Email, FieldType::Url => in_array($type, [FieldType::ShortText, FieldType::LongText], true),
            default => false,
        };
        $max = config($type === FieldType::ShortText ? 'testimonials.fields.max_short_answer_length' : 'testimonials.fields.max_answer_length');

        if (! $widening || $field->testimonialValues()->whereRaw('CHAR_LENGTH(value) > ?', [$max])->exists()) {
            throw ValidationException::withMessages(["fields.$index.type" => 'Existing answers are incompatible with this type. Create a replacement field instead.']);
        }
    }
}
