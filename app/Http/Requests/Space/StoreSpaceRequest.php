<?php

namespace App\Http\Requests\Space;

use App\Rules\DerivableSlug;
use App\Rules\ReservedSlug;
use App\Support\SpaceSlug;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSpaceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * Authorisation is the policy's job; this request only validates.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160', new DerivableSlug],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'prompt' => ['nullable', 'string', 'max:500'],
            'slug' => [
                'nullable',
                'string',
                'max:'.SpaceSlug::MAX_LENGTH,
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('spaces', 'slug')->whereNull('deleted_at'),
                new ReservedSlug,
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex' => 'The slug may only contain lowercase letters, digits and single hyphens.',
            'slug.unique' => 'That address is already taken. Please choose another.',
        ];
    }
}
