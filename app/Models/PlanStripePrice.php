<?php

namespace App\Models;

use Database\Factories\PlanStripePriceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $plan_id
 * @property string $stripe_price_id
 * @property int $price_amount
 * @property string $currency
 * @property bool $is_active
 */
#[Fillable([
    'plan_id',
    'stripe_price_id',
    'price_amount',
    'currency',
    'is_active',
])]
class PlanStripePrice extends Model
{
    /** @use HasFactory<PlanStripePriceFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_amount' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * The plan this Stripe Price resolves to.
     *
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }
}
