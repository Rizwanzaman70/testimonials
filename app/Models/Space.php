<?php

namespace App\Models;

use App\Enums\FieldLifecycle;
use App\Enums\FieldMode;
use App\Enums\SpaceStatus;
use App\Models\Concerns\HasImmutablePublicId;
use Database\Factories\SpaceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property string|null $subtitle
 * @property string|null $prompt
 * @property string|null $slug
 * @property string|null $deleted_slug
 * @property string $public_id
 * @property string $theme
 * @property bool $rating_enabled
 * @property SpaceStatus $status
 * @property Carbon|null $deleted_at
 */
#[Fillable([
    'user_id',
    'title',
    'subtitle',
    'prompt',
    'slug',
    'deleted_slug',
    'theme',
    'rating_enabled',
    'status',
])]
class Space extends Model
{
    /** @use HasFactory<SpaceFactory> */
    use HasFactory, HasImmutablePublicId, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating_enabled' => 'boolean',
            'status' => SpaceStatus::class,
            'deleted_at' => 'datetime',
        ];
    }

    /**
     * The user who owns this space.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The respondent field definitions belonging to this space.
     *
     * @return HasMany<SpaceField, $this>
     */
    public function spaceFields(): HasMany
    {
        return $this->hasMany(SpaceField::class);
    }

    /**
     * @return HasMany<SpaceField, $this>
     */
    public function collectionFields(): HasMany
    {
        return $this->spaceFields()
            ->where('lifecycle', FieldLifecycle::Active)
            ->whereIn('mode', [FieldMode::Optional, FieldMode::Required])
            ->orderBy('display_order')
            ->orderBy('id');
    }

    public function collectionTheme(): string
    {
        if (array_key_exists($this->theme, config('testimonials.themes'))) {
            return $this->theme;
        }

        Log::warning('Unknown collection theme.', ['space_id' => $this->id]);

        return 'minimal';
    }

    /**
     * The testimonials belonging to this space.
     *
     * @return HasMany<Testimonial, $this>
     */
    public function testimonials(): HasMany
    {
        return $this->hasMany(Testimonial::class);
    }

    /**
     * The embeds belonging to this space.
     *
     * @return HasMany<Embed, $this>
     */
    public function embeds(): HasMany
    {
        return $this->hasMany(Embed::class);
    }

    /**
     * The variable answers belonging to this space.
     *
     * @return HasMany<TestimonialValue, $this>
     */
    public function testimonialValues(): HasMany
    {
        return $this->hasMany(TestimonialValue::class);
    }

    /**
     * Release the slug when the space is soft-deleted, preserving the original
     * in `deleted_slug` so that a restoration can offer it again.
     */
    protected static function booted(): void
    {
        static::deleting(function (Space $space): void {
            if ($space->isForceDeleting()) {
                return;
            }

            if ($space->slug !== null) {
                $space->deleted_slug = $space->slug;
                $space->slug = null;
            }

            $space->saveQuietly();
        });
    }
}
