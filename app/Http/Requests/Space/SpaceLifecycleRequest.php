<?php

namespace App\Http\Requests\Space;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SpaceLifecycleRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $confirm = $this->input('operation') === 'purge';

        return [
            'operation' => ['required', Rule::in(['archive', 'unarchive', 'delete', 'restore', 'purge'])],
            'impact' => $confirm ? ['required', 'array:testimonials,answers,embeds,fields,assets'] : ['missing'],
            'impact.testimonials' => $confirm ? ['required', 'integer', 'min:0'] : ['missing'],
            'impact.answers' => $confirm ? ['required', 'integer', 'min:0'] : ['missing'],
            'impact.embeds' => $confirm ? ['required', 'integer', 'min:0'] : ['missing'],
            'impact.fields' => $confirm ? ['required', 'integer', 'min:0'] : ['missing'],
            'impact.assets' => $confirm ? ['required', 'integer', 'min:0'] : ['missing'],
            'confirmed' => $confirm ? ['required', 'accepted'] : ['missing'],
        ];
    }
}
