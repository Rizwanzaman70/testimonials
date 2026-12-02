<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUserThroughSpace;
use Database\Factories\EmbedFieldVisibilityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $embed_id
 * @property int $space_field_id
 * @property int $space_id
 * @property bool $visible
 */
#[Fillable([
    'embed_id',
    'space_field_id',
    'visible',
])]
class EmbedFieldVisibility extends Model
{
    /** @use HasFactory<EmbedFieldVisibilityFactory> */
    use BelongsToUserThroughSpace, HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'embed_field_visibility';

    /**
     * The attributes that ordinary mass assignment may never write.
     *
     * The space reference is an integrity column: it exists so the database can
     * bind this row to both of its parents by their space reference. It is always
     * derived by the server from the trusted parent embed, never accepted from
     * client input.
     *
     * @var list<string>
     */
    protected $guarded = [
        'space_id',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'visible' => 'boolean',
        ];
    }

    /**
     * The embed this visibility row belongs to.
     *
     * @return BelongsTo<Embed, $this>
     */
    public function embed(): BelongsTo
    {
        return $this->belongsTo(Embed::class);
    }

    /**
     * The field definition this visibility row applies to.
     *
     * @return BelongsTo<SpaceField, $this>
     */
    public function spaceField(): BelongsTo
    {
        return $this->belongsTo(SpaceField::class);
    }

    /**
     * Derive the integrity space reference from the trusted parent embed.
     */
    protected static function booted(): void
    {
        static::creating(function (EmbedFieldVisibility $visibility): void {
            $embed = $visibility->embed ?? Embed::query()->find($visibility->embed_id);

            if ($embed !== null) {
                $visibility->space_id = $embed->space_id;
            }
        });
    }
}
