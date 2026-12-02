<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUserThroughSpace;
use App\Models\Concerns\PubliclyVisible;
use Database\Factories\TestimonialFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $space_id
 * @property string $name
 * @property string $email
 * @property string $email_normalized
 * @property string $text
 * @property int|null $rating
 * @property Carbon|null $consented_at
 * @property string|null $consent_text_version
 * @property Carbon|null $consent_withdrawn_at
 * @property bool $is_favourite
 * @property bool $is_wall_of_love
 * @property bool $is_hidden
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable([
    'name',
    'email',
    'text',
    'rating',
    'is_favourite',
    'is_wall_of_love',
    'is_hidden',
])]
class Testimonial extends Model
{
    /** @use HasFactory<TestimonialFactory> */
    use BelongsToUserThroughSpace, HasFactory, PubliclyVisible, SoftDeletes;

    /**
     * The attributes that ordinary mass assignment may never write.
     *
     * The consent evidence — the grant timestamp, the disclosure version and the
     * original submission timestamp — is the record that a respondent agreed to a
     * specific wording at a specific time. If ordinary editing could rewrite it,
     * the record would prove nothing. The space reference and the creation
     * timestamp are protected alongside it so that provenance cannot be rewritten
     * either.
     *
     * `consent_withdrawn_at` is listed here too: it may only be written by the
     * explicitly authorised withdrawal operation exposed by
     * {@see static::withdrawConsent()}, never by ordinary editing or ordinary
     * mass assignment.
     *
     * @var list<string>
     */
    protected $guarded = [
        'consented_at',
        'consent_text_version',
        'consent_withdrawn_at',
        'created_at',
        'space_id',
    ];

    /**
     * The publication guard's own escape hatch.
     *
     * When this flag is set, the publication guard stands down for the current
     * save only. It exists so that the operations which are *supposed* to remove
     * a testimonial from the public surfaces — withdrawing consent, hiding the
     * testimonial, deleting it — are not themselves blocked by the guard.
     */
    protected bool $publicationGuardSuspended = false;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'consented_at' => 'datetime',
            'consent_withdrawn_at' => 'datetime',
            'is_favourite' => 'boolean',
            'is_wall_of_love' => 'boolean',
            'is_hidden' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    /**
     * The variable answers belonging to this testimonial.
     *
     * @return HasMany<TestimonialValue, $this>
     */
    public function testimonialValues(): HasMany
    {
        return $this->hasMany(TestimonialValue::class);
    }

    /**
     * Derive the normalised form of an email address.
     *
     * The normalisation is a trim and a lowercase, and nothing else. No
     * provider-specific dot removal or plus-address stripping is applied, because
     * collapsing those addresses would merge two different people into one
     * analytics row.
     */
    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    /**
     * Record an authorised consent withdrawal.
     *
     * The original consent timestamp is left untouched, so the historical fact
     * that consent was given remains intact alongside the withdrawal.
     */
    public function withdrawConsent(): void
    {
        $this->withoutPublicationGuard(function (): void {
            $this->forceFill([
                'consent_withdrawn_at' => now(),
            ])->save();
        });
    }

    /**
     * Run a callback with the publication guard stood down.
     *
     * The guard prevents an ordinary operation from *newly* selecting a
     * testimonial for the Wall of Love without consent. It must not prevent the
     * operations that take a testimonial *away* from the public surfaces:
     * withdrawing consent, hiding it, and deleting it. Those operations change
     * the flag downwards, so they are never blocked by the guard in the first
     * place — this method exists for the case where such an operation also
     * writes other attributes in the same save.
     *
     * @param  callable(): void  $callback
     */
    public function withoutPublicationGuard(callable $callback): void
    {
        $suspended = $this->publicationGuardSuspended;
        $this->publicationGuardSuspended = true;

        try {
            $callback();
        } finally {
            $this->publicationGuardSuspended = $suspended;
        }
    }

    /**
     * Determine whether the testimonial may be selected for publication.
     *
     * A testimonial may be published only when consent was granted and has not
     * been withdrawn. The remaining conditions of the canonical predicate — the
     * Wall of Love selection, the hidden flag, the deletion marker and the state
     * of the parent space — are not checked here: they are the owner's
     * moderation decisions and the space's own state, and the read-time scope
     * checks all six of them independently.
     */
    public function canBePublished(): bool
    {
        return $this->consented_at !== null && $this->consent_withdrawn_at === null;
    }

    /**
     * Keep the original and normalised email representations in step, and stop
     * an ordinary operation from newly publishing a testimonial that has no
     * consent.
     */
    protected static function booted(): void
    {
        static::saving(function (Testimonial $testimonial): void {
            if ($testimonial->isDirty('email')) {
                $testimonial->email_normalized = static::normalizeEmail((string) $testimonial->email);
            }

            $testimonial->guardAgainstPublicationWithoutConsent();
        });
    }

    /**
     * Stop an ordinary save from newly selecting the testimonial for the Wall
     * of Love when consent has not been granted.
     *
     * The guard only applies when the Wall of Love flag is being *raised*. An
     * operation that clears the flag, or that leaves it alone, is never
     * blocked — so hiding a testimonial, deleting it, and withdrawing consent
     * all remain possible.
     *
     * A testimonial that was already selected before consent was withdrawn, or
     * before it was hidden, keeps its selection. The guard is about not
     * *newly* making a public claim that the respondent never authorised.
     */
    protected function guardAgainstPublicationWithoutConsent(): void
    {
        if ($this->publicationGuardSuspended) {
            return;
        }

        if (! $this->isDirty('is_wall_of_love')) {
            return;
        }

        if (! $this->getAttribute('is_wall_of_love')) {
            return;
        }

        if ($this->canBePublished()) {
            return;
        }

        $this->setAttribute('is_wall_of_love', false);
    }
}
