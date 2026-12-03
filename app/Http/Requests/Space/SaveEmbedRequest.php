<?php

namespace App\Http\Requests\Space;

use App\Enums\EmbedLayout;
use App\Enums\EmbedThemeMode;
use App\Models\Space;
use App\Rules\HexColor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveEmbedRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:120'],
            'layout' => ['required', Rule::enum(EmbedLayout::class)],
            'theme_mode' => ['required', Rule::enum(EmbedThemeMode::class)],
            'background_color' => ['required', new HexColor],
            'animation_enabled' => ['required', 'boolean'],
            'spacing_preset' => ['required', Rule::in(config('testimonials.embeds.spacing_presets'))],
            'card_style' => ['required', Rule::in(config('testimonials.embeds.card_styles'))],
            'item_limit' => ['required', 'integer', 'min:'.config('testimonials.embeds.item_limit.min'), 'max:'.config('testimonials.embeds.item_limit.max')],
            'show_rating' => ['required', 'boolean'],
            'fields' => ['sometimes', 'array', 'list', 'max:100'],
            'fields.*' => ['required', 'integer', 'min:1', 'distinct'],
        ];
    }
}
