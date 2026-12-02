<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUserThroughSpace;
use Database\Factories\TestimonialValueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $testimonial_id
 * @property int $space_field_id
 * @property int $space_id
 * @property string|null $value
 */
#[Fillable([
    'testimonial_id',
    'space_field_id',
    'value',
])]
class TestimonialValue extends Model
{
    /** @use HasFactory<TestimonialValueFactory> */
    use BelongsToUserThroughSpace, HasFactory;

    /**
     * The attributes that ordinary mass assignment may never write.
     *
     * The space reference is an integrity column: it exists so the database can
     * bind this answer to both of its parents by their space reference. It is
     * always derived by the server from the trusted parent testimonial, never
     * accepted from client input.
     *
     * @var list<string>
     */
    protected $guarded = [
        'space_id',
    ];

    /**
     * The testimonial this answer belongs to.
     *
     * @return BelongsTo<Testimonial, $this>
     */
    public function testimonial(): BelongsTo
    {
        return $this->belongsTo(Testimonial::class);
    }

    /**
     * The field definition this answer responds to.
     *
     * @return BelongsTo<SpaceField, $this>
     */
    public function spaceField(): BelongsTo
    {
        return $this->belongsTo(SpaceField::class);
    }

    /**
     * Derive the integrity space reference from the trusted parent testimonial.
     */
    protected static function booted(): void
    {
        static::creating(function (TestimonialValue $value): void {
            $testimonial = $value->testimonial ?? Testimonial::query()->find($value->testimonial_id);

            if ($testimonial !== null) {
                $value->space_id = $testimonial->space_id;
            }
        });
    }
}
