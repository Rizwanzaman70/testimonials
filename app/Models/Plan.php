<?php

namespace App\Models;

use App\Enums\BillingInterval;
use Database\Factories\PlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property int $price_amount
 * @property string $currency
 * @property BillingInterval $billing_interval
 * @property int $max_spaces
 * @property int $max_testimonials_per_space
 * @property string|null $stripe_price_id
 * @property bool $is_active
 */
#[Fillable([
    'name',
    'slug',
    'price_amount',
    'currency',
    'billing_interval',
    'max_spaces',
    'max_testimonials_per_space',
    'stripe_price_id',
    'is_active',
])]
class Plan extends Model
{
    /** @use HasFactory<PlanFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'billing_interval' => BillingInterval::class,
            'price_amount' => 'integer',
            'max_spaces' => 'integer',
            'max_testimonials_per_space' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * The historical Stripe Price mappings that resolve to this plan.
     *
     * @return HasMany<PlanStripePrice, $this>
     */
    public function planStripePrices(): HasMany
    {
        return $this->hasMany(PlanStripePrice::class);
    }

    /**
     * The subscriptions that resolve to this plan.
     *
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }
}
