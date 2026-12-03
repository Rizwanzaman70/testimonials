<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Cashier\Cashier;
use RuntimeException;
use Stripe\StripeClient;

class StripeBillingGateway
{
    public function configured(): bool
    {
        return config('testimonials.stripe.enabled') === true
            && str_starts_with((string) config('cashier.secret'), 'sk_test_')
            && str_starts_with((string) config('cashier.webhook.secret'), 'whsec_')
            && str_starts_with((string) config('testimonials.stripe.pro_price_id'), 'price_');
    }

    public function checkout(User $owner, Plan $plan): string
    {
        $client = $this->client();
        $priceId = (string) config('testimonials.stripe.pro_price_id');
        $price = $client->prices->retrieve($priceId);
        $priceData = $price->toArray();
        if (! $price->active || $price->livemode || $price->currency !== $plan->currency
            || $price->unit_amount !== $plan->price_amount || data_get($priceData, 'recurring.interval') !== $plan->billing_interval->value
            || data_get($priceData, 'recurring.interval_count') !== 1) {
            throw ValidationException::withMessages(['billing' => 'The configured Stripe Price does not match the plan. Contact support.']);
        }

        // Persist the customer before creating Checkout, even if Checkout fails.
        $customer = DB::transaction(function () use ($client, $owner): string {
            $locked = User::query()->lockForUpdate()->findOrFail($owner->id);
            $existing = $locked->getAttribute('stripe_id');
            if (is_string($existing) && $existing !== '') {
                return $existing;
            }

            $customer = $client->customers->create([
                'email' => $locked->email,
                'name' => $locked->name,
            ], ['idempotency_key' => 'testimonials-customer-'.hash('sha256', config('app.url').'|'.$locked->id.'|'.$locked->created_at?->timestamp)]);
            $locked->forceFill(['stripe_id' => $customer->id])->save();

            return $customer->id;
        });

        return DB::transaction(function () use ($client, $owner, $plan, $priceId, $customer): string {
            User::query()->lockForUpdate()->findOrFail($owner->id);
            foreach ($client->subscriptions->all(['customer' => $customer, 'status' => 'all', 'limit' => 100])->autoPagingIterator() as $subscription) {
                if (! in_array($subscription->status, ['canceled', 'incomplete_expired'], true)) {
                    throw ValidationException::withMessages(['billing' => 'You already have a subscription. Use Manage subscription to update it.']);
                }
            }

            // Reuse an open session instead of creating another subscription.
            foreach ($client->checkout->sessions->all(['customer' => $customer, 'status' => 'open', 'limit' => 100])->autoPagingIterator() as $session) {
                if ($session->mode === 'subscription') {
                    $sessionData = $session->toArray();
                    if (data_get($sessionData, 'metadata.plan') === $plan->slug && data_get($sessionData, 'metadata.price') === $priceId && is_string($session->url)) {
                        return $this->hostedUrl($session->url, 'checkout.stripe.com');
                    }

                    throw ValidationException::withMessages(['billing' => 'An existing Checkout session is still open. Complete it or wait for it to expire.']);
                }
            }

            $session = $client->checkout->sessions->create([
                'customer' => $customer,
                'mode' => 'subscription',
                'line_items' => [['price' => $priceId, 'quantity' => 1]],
                'client_reference_id' => (string) $owner->id,
                'metadata' => ['plan' => $plan->slug, 'price' => $priceId],
                'subscription_data' => ['metadata' => ['type' => 'default']],
                'success_url' => route('billing.index', ['checkout' => 'returned']),
                'cancel_url' => route('billing.index', ['checkout' => 'cancelled']),
            ]);

            return $this->hostedUrl((string) $session->url, 'checkout.stripe.com');
        });
    }

    public function portal(User $owner): string
    {
        $customer = $owner->getAttribute('stripe_id');
        if (! is_string($customer) || $customer === '') {
            throw ValidationException::withMessages(['billing' => 'No Stripe customer exists for this account.']);
        }

        $session = $this->client()->billingPortal->sessions->create([
            'customer' => $customer,
            'return_url' => route('billing.index'),
        ]);

        return $this->hostedUrl($session->url, 'billing.stripe.com');
    }

    /** @return array<string, mixed> */
    public function subscription(string $id): array
    {
        return $this->client()->subscriptions->retrieve($id)->toArray();
    }

    private function client(): StripeClient
    {
        if (! $this->configured()) {
            throw new RuntimeException('Test billing is not configured.');
        }

        return Cashier::stripe();
    }

    private function hostedUrl(string $url, string $host): string
    {
        $parts = parse_url($url);
        if ($parts === false || ($parts['scheme'] ?? '') !== 'https' || ($parts['host'] ?? '') !== $host
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            throw new RuntimeException('Unexpected Stripe redirect URL.');
        }

        return $url;
    }
}
