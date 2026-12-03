<?php

namespace App\Http\Requests\Space;

use App\Enums\FieldMode;
use App\Enums\FieldType;
use App\Models\Space;
use App\Models\SpaceField;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTestimonialRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Space $space */
        $space = $this->attributes->get('collection.space');
        $fields = $space->collectionFields()->get();
        $this->attributes->set('collection.fields', $fields);

        $long = config('testimonials.fields.max_answer_length');
        $short = config('testimonials.fields.max_short_answer_length');
        $keys = $fields->pluck('field_key')->all();

        $rules = [
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'text' => ['required', 'string', "max:{$long}"],
            'rating' => $space->rating_enabled ? ['required', function (string $attribute, mixed $value, Closure $fail): void {
                if (! in_array($value, [1, 2, 3, 4, 5, '1', '2', '3', '4', '5'], true)) {
                    $fail('Choose a rating from 1 to 5.');
                }
            }] : ['missing'],
            'consent' => ['sometimes', 'boolean'],
            'answers' => $keys === [] ? ['prohibited'] : ['sometimes', 'array:'.implode(',', $keys)],
        ];

        foreach ($fields as $field) {
            $key = 'answers.'.$field->field_key;
            $presence = $field->mode === FieldMode::Required ? 'required' : 'nullable';

            $rules[$key] = [$presence, ...match ($field->field_type) {
                FieldType::ShortText => ['string', "max:{$short}"],
                FieldType::LongText => ['string', "max:{$long}"],
                FieldType::Url => ['string', 'url:http,https', "max:{$long}"],
                FieldType::Email => ['string', 'email', 'max:255'],
                FieldType::Image => [
                    'file',
                    'mimes:jpg,jpeg,png,webp',
                    'max:'.config('testimonials.collection.avatar_max_kilobytes'),
                    Rule::dimensions()->maxWidth(config('testimonials.collection.avatar_max_dimension'))
                        ->maxHeight(config('testimonials.collection.avatar_max_dimension')),
                ],
                FieldType::SocialProfile => ['array', 'list', 'max:'.config('testimonials.collection.max_social_profiles')],
            }];

            if ($field->field_type === FieldType::SocialProfile) {
                $rules[$key.'.*'] = ['required', 'array:label,url'];
                $rules[$key.'.*.label'] = ['required', 'string', 'max:'.config('testimonials.fields.max_label_length')];
                $rules[$key.'.*.url'] = ['required', 'string', 'url:http,https', "max:{$long}"];
            }
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        /** @var Collection<int, SpaceField> $fields */
        $fields = $this->attributes->get('collection.fields');

        return $fields->mapWithKeys(fn ($field) => ['answers.'.$field->field_key => $field->label])->all();
    }
}
