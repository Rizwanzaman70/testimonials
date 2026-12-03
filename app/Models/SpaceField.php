<?php

namespace App\Models;

use App\Enums\FieldLifecycle;
use App\Enums\FieldMode;
use App\Enums\FieldType;
use App\Models\Concerns\BelongsToUserThroughSpace;
use Database\Factories\SpaceFieldFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $space_id
 * @property string $field_key
 * @property string $label
 * @property FieldType $field_type
 * @property bool $is_predefined
 * @property FieldMode $mode
 * @property int $display_order
 * @property bool $show_on_wall
 * @property bool $is_public_displayable
 * @property FieldLifecycle $lifecycle
 */
#[Fillable([
    'space_id',
    'field_key',
    'label',
    'field_type',
    'is_predefined',
    'mode',
    'display_order',
    'is_public_displayable',
    'lifecycle',
])]
class SpaceField extends Model
{
    /** @use HasFactory<SpaceFieldFactory> */
    use BelongsToUserThroughSpace, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_predefined' => 'boolean',
            'mode' => FieldMode::class,
            'field_type' => FieldType::class,
            'display_order' => 'integer',
            'is_public_displayable' => 'boolean',
            'show_on_wall' => 'boolean',
            'lifecycle' => FieldLifecycle::class,
        ];
    }

    /**
     * The variable answers recorded against this field definition.
     *
     * @return HasMany<TestimonialValue, $this>
     */
    public function testimonialValues(): HasMany
    {
        return $this->hasMany(TestimonialValue::class);
    }

    public function isEligibleForPublicDisplay(): bool
    {
        return $this->lifecycle === FieldLifecycle::Active
            && in_array($this->mode, [FieldMode::Optional, FieldMode::Required], true)
            && $this->is_public_displayable;
    }

    /**
     * The per-embed visibility rows recorded against this field definition.
     *
     * @return HasMany<EmbedFieldVisibility, $this>
     */
    public function embedFieldVisibility(): HasMany
    {
        return $this->hasMany(EmbedFieldVisibility::class);
    }

    /**
     * Generate a stable key for a custom field on creation, and never change an
     * existing key — the key is what collected answers are linked by.
     *
     * A custom field's key is server-generated. A key that is supplied is
     * accepted only when it is one of the six predefined keys, which are fixed
     * by the data model; any other supplied key is replaced by a generated one.
     * That keeps a custom field from claiming a key that belongs to the
     * predefined set, a key that belongs to the mandatory testimonial core, or
     * a key that belongs to one of the testimonial record's internal columns.
     */
    protected static function booted(): void
    {
        static::creating(function (SpaceField $field): void {
            if ($field->is_predefined) {
                return;
            }

            $field->field_key = 'custom_'.Str::lower(Str::random(16));
        });

        static::saving(function (SpaceField $field): void {
            if (! $field->exists) {
                return;
            }

            $original = $field->getOriginal('field_key');

            if ($original === null) {
                return;
            }

            $field->field_key = $original;
        });
    }
}
