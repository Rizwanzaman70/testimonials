<?php

namespace App\Http\Requests\Space;

use App\Enums\FieldMode;
use App\Enums\FieldType;
use App\Models\Space;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCollectionSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $space = $this->route('space');

        return $space instanceof Space && $this->user()?->can('update', $space) === true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'theme' => ['required', 'string', Rule::in(array_keys(config('testimonials.themes')))],
            'rating_enabled' => ['required', 'boolean'],
            'fields' => ['present', 'array', 'list'],
            'fields.*' => ['array:id,label,type,mode,is_public_displayable,retire'],
            'fields.*.id' => ['sometimes', 'required', 'integer', 'min:1', 'distinct'],
            'fields.*.label' => ['required', 'string', 'max:'.config('testimonials.fields.max_label_length')],
            'fields.*.type' => ['required', Rule::enum(FieldType::class)],
            'fields.*.mode' => ['required', Rule::enum(FieldMode::class)],
            'fields.*.is_public_displayable' => ['required', 'boolean'],
            'fields.*.retire' => ['sometimes', 'required', 'boolean'],
        ];
    }
}
