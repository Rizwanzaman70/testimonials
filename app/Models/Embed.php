<?php

namespace App\Models;

use App\Enums\EmbedLayout;
use App\Enums\EmbedThemeMode;
use App\Models\Concerns\BelongsToUserThroughSpace;
use App\Models\Concerns\HasImmutablePublicId;
use Database\Factories\EmbedFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $space_id
 * @property string $public_id
 * @property string $name
 * @property EmbedLayout $layout
 * @property EmbedThemeMode $theme_mode
 * @property string $background_color
 * @property bool $animation_enabled
 * @property string $spacing_preset
 * @property string $card_style
 * @property int $item_limit
 * @property array<string, mixed>|null $display_options
 */
#[Fillable([
    'space_id',
    'name',
    'layout',
    'theme_mode',
    'background_color',
    'animation_enabled',
    'spacing_preset',
    'card_style',
    'item_limit',
    'display_options',
])]
class Embed extends Model
{
    /** @use HasFactory<EmbedFactory> */
    use BelongsToUserThroughSpace, HasFactory, HasImmutablePublicId;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'layout' => EmbedLayout::class,
            'theme_mode' => EmbedThemeMode::class,
            'animation_enabled' => 'boolean',
            'item_limit' => 'integer',
            'display_options' => 'array',
        ];
    }

    /**
     * The per-field visibility rows recorded against this embed.
     *
     * @return HasMany<EmbedFieldVisibility, $this>
     */
    public function embedFieldVisibility(): HasMany
    {
        return $this->hasMany(EmbedFieldVisibility::class);
    }
}
