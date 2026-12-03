<?php

namespace App\Services;

use App\Models\PlanStripePrice;
use App\Models\Subscription;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class StripeSubscriptionSync
{
    public function __construct(private StripeBillingGateway $gateway) {}

    /**
     * Called under the ledger transaction and the owner's row lock.
     * Fetch current authoritative Stripe state rather than trusting event order.
     */
    public function execute(User $owner, string $id, string $customer): void
    {
        $data = $this->gateway->subscription($id);
        if (($data['id'] ?? null) !== $id || ($data['customer'] ?? null) !== $customer || ($data['livemode'] ?? null) !== false) {
            throw new RuntimeException('Unexpected subscription identity or mode.');
        }

        $status = $data['status'] ?? null;
        if (! is_string($status) || ! in_array($status, ['active', 'trialing', 'past_due', 'unpaid', 'incomplete', 'incomplete_expired', 'canceled', 'paused'], true)) {
            throw new RuntimeException('Unknown subscription state.');
        }

        $items = data_get($data, 'items.data', []);
        if (! is_array($items)) {
            throw new RuntimeException('Invalid subscription items.');
        }

        $first = count($items) === 1 ? reset($items) : null;
        $price = is_array($first) && is_array($first['price'] ?? null) ? $first['price'] : [];
        $priceId = is_string($price['id'] ?? null) ? $price['id'] : null;
        $quantity = is_array($first) && is_int($first['quantity'] ?? null) ? $first['quantity'] : null;
        $mapping = $priceId === null ? null : PlanStripePrice::query()->where('stripe_price_id', $priceId)->first();
        $plan = $mapping?->plan;
        $verified = $plan !== null && $mapping !== null && $plan->slug === 'pro'
            && $quantity === 1 && ($price['livemode'] ?? null) === false
            && ($price['unit_amount'] ?? null) === $mapping->price_amount
            && ($price['currency'] ?? null) === $mapping->currency
            && data_get($price, 'recurring.interval') === $plan->billing_interval->value
            && data_get($price, 'recurring.interval_count') === 1;

        if (! $verified) {
            Log::channel('stripe')->warning('Unmapped or unsupported subscription price.', ['subscription_id' => $id]);
        }

        $start = $this->date($data['current_period_start'] ?? (is_array($first) ? ($first['current_period_start'] ?? null) : null));
        $end = $this->date($data['current_period_end'] ?? (is_array($first) ? ($first['current_period_end'] ?? null) : null));
        $endsAt = $this->date($data['cancel_at'] ?? null);
        if (($data['cancel_at_period_end'] ?? false) === true) {
            $endsAt ??= $end;
        }
        if ($status === 'canceled') {
            $endsAt = $this->date($data['ended_at'] ?? null) ?? now();
        }
        if (($data['cancel_at_period_end'] ?? false) === true && $endsAt === null) {
            $verified = false;
        }

        $subscription = Subscription::query()->where('stripe_id', $id)->first();
        if ($subscription !== null && $subscription->user_id !== $owner->id) {
            throw new RuntimeException('Subscription is already assigned to another account.');
        }

        $subscription ??= new Subscription;
        $subscription->fill([
            'user_id' => $owner->id,
            'type' => 'default',
            'stripe_id' => $id,
            'stripe_status' => $status,
            'stripe_price' => $priceId,
            'quantity' => $quantity,
            'plan_id' => $verified ? $plan?->id : null,
            'current_period_start' => $start,
            'current_period_end' => $end,
            'trial_ends_at' => $this->date($data['trial_end'] ?? null),
            'ends_at' => $endsAt,
        ]);
        $subscription->save();

        $itemIds = [];
        foreach ($items as $item) {
            if (! is_array($item) || ! is_string($item['id'] ?? null)
                || ! is_string(data_get($item, 'price.id')) || ! is_string(data_get($item, 'price.product'))) {
                throw new RuntimeException('Invalid Stripe subscription item.');
            }

            $itemIds[] = $item['id'];
            $subscription->items()->updateOrCreate(['stripe_id' => $item['id']], [
                'stripe_product' => data_get($item, 'price.product'),
                'stripe_price' => data_get($item, 'price.id'),
                'quantity' => $item['quantity'] ?? null,
            ]);
        }
        $subscription->items()->whereNotIn('stripe_id', $itemIds)->delete();
    }

    private function date(mixed $timestamp): ?CarbonImmutable
    {
        return is_int($timestamp) && $timestamp > 0 ? CarbonImmutable::createFromTimestampUTC($timestamp) : null;
    }
}
