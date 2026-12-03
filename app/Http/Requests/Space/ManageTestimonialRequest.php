<?php

namespace App\Http\Requests\Space;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ManageTestimonialRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $purging = $this->input('operation') === 'purge';
        $editing = $this->input('operation') === 'edit';
        $settingFlag = in_array($this->input('operation'), ['favourite', 'wall-of-love', 'hide'], true);

        return [
            'operation' => ['required', 'string', Rule::in(['edit', 'favourite', 'wall-of-love', 'hide', 'withdraw', 'delete', 'restore', 'purge'])],
            'name' => $editing ? ['required', 'string', 'max:160'] : ['missing'],
            'email' => $editing ? ['required', 'string', 'email', 'max:255'] : ['missing'],
            'text' => $editing ? ['required', 'string', 'max:'.config('testimonials.fields.max_answer_length')] : ['missing'],
            'enabled' => $settingFlag ? ['required', 'boolean'] : ['missing'],
            'impact' => $purging ? ['required', 'array:testimonials,answers,embeds,fields,assets'] : ['missing'],
            'impact.testimonials' => $purging ? ['required', 'integer', 'min:0'] : ['missing'],
            'impact.answers' => $purging ? ['required', 'integer', 'min:0'] : ['missing'],
            'impact.embeds' => $purging ? ['required', 'integer', 'min:0'] : ['missing'],
            'impact.fields' => $purging ? ['required', 'integer', 'min:0'] : ['missing'],
            'impact.assets' => $purging ? ['required', 'integer', 'min:0'] : ['missing'],
            'confirmed' => $purging ? ['required', 'accepted'] : ['missing'],
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (array_diff_key($this->all(), $this->rules(), ['_token' => true, '_method' => true]) !== []) {
                    $validator->errors()->add('operation', 'This request contains unsupported fields.');
                }
            },
        ];
    }
}
