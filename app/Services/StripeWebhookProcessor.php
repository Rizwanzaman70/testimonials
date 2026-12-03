<?php

namespace App\Services;

use App\Enums\WebhookEventStatus;
use App\Models\User;
use App\Models\WebhookEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class StripeWebhookProcessor
{
    public function __construct(private StripeSubscriptionSync $sync) {}

    /** @param array<string, mixed> $object */
    public function receive(string $eventId, string $type, array $object): bool
    {
        $subscription = match ($type) {
            'customer.subscription.created', 'customer.subscription.updated', 'customer.subscription.deleted' => $object['id'] ?? null,
            'checkout.session.completed', 'checkout.session.async_payment_succeeded', 'checkout.session.async_payment_failed' => $object['subscription'] ?? null,
            'invoice.payment_succeeded', 'invoice.payment_failed', 'invoice.paid' => data_get($object, 'parent.subscription_details.subscription') ?? $object['subscription'] ?? null,
            default => null,
        };
        $customer = $object['customer'] ?? null;

        // Store only the identifiers needed to retrieve current state; never the raw object.
        $event = WebhookEvent::query()->firstOrCreate(['stripe_event_id' => $eventId], [
            'type' => $type,
            'payload' => [
                'customer' => $this->identifier($customer, 'cus_'),
                'subscription' => $this->identifier($subscription, 'sub_'),
            ],
            'status' => WebhookEventStatus::Pending,
            'received_at' => now(),
            'attempts' => 0,
        ]);

        return $this->process($event->id);
    }

    private function identifier(mixed $value, string $prefix): ?string
    {
        if (is_array($value)) {
            $value = $value['id'] ?? null;
        }

        return is_string($value) && str_starts_with($value, $prefix) && preg_match('/\A[a-zA-Z0-9_]{1,255}\z/', $value) === 1 ? $value : null;
    }

    public function process(int $id): bool
    {
        $attempt = DB::transaction(function () use ($id): ?int {
            $event = WebhookEvent::query()->lockForUpdate()->findOrFail($id);
            if ($event->status === WebhookEventStatus::Processed) {
                return null;
            }

            if ($event->status === WebhookEventStatus::Processing
                && $event->getAttribute('updated_at') > now()->subMinutes((int) config('testimonials.retention.webhook_claim_age_minutes'))) {
                return null;
            }

            $event->update([
                'status' => WebhookEventStatus::Processing,
                'attempts' => $event->attempts + 1,
                'last_error' => null,
            ]);

            return $event->attempts;
        });
        if ($attempt === null) {
            return true;
        }

        try {
            DB::transaction(function () use ($id, $attempt): void {
                $event = WebhookEvent::query()->lockForUpdate()->findOrFail($id);
                if ($event->status !== WebhookEventStatus::Processing || $event->attempts !== $attempt) {
                    return;
                }

                $customer = $event->payload['customer'] ?? null;
                $subscription = $event->payload['subscription'] ?? null;
                if (is_string($customer) && is_string($subscription)) {
                    // Serialize all subscription mutations for the same account.
                    $owner = User::query()->where('stripe_id', $customer)->lockForUpdate()->first();
                    if ($owner !== null) {
                        $this->sync->execute($owner, $subscription, $customer);
                    }
                } elseif ($subscription !== null) {
                    throw new RuntimeException('Subscription event has no customer.');
                }

                $event->update([
                    'status' => WebhookEventStatus::Processed,
                    'processed_at' => now(),
                    'last_error' => null,
                ]);
            });
        } catch (Throwable $exception) {
            WebhookEvent::query()->whereKey($id)->where('attempts', $attempt)
                ->where('status', WebhookEventStatus::Processing)->update([
                    'status' => WebhookEventStatus::Failed,
                    'last_error' => $exception::class,
                ]);
            $this->log($id, $attempt, 'failed', $exception::class);

            return false;
        }

        $this->log($id, $attempt, 'processed');

        return true;
    }

    private function log(int $id, int $attempt, string $outcome, ?string $error = null): void
    {
        $event = WebhookEvent::query()->findOrFail($id);
        Log::channel('stripe')->info('Stripe event processing.', [
            'event_id' => $event->stripe_event_id,
            'type' => $event->type,
            'attempt' => $attempt,
            'outcome' => $outcome,
            'error' => $error,
        ]);
    }

    public function maintain(): int
    {
        $failed = 0;
        $stale = now()->subMinutes((int) config('testimonials.retention.webhook_claim_age_minutes'));
        WebhookEvent::query()->where(function ($query) use ($stale): void {
            $query->whereIn('status', [WebhookEventStatus::Pending, WebhookEventStatus::Failed])
                ->orWhere(fn ($processing) => $processing->where('status', WebhookEventStatus::Processing)->where('updated_at', '<=', $stale));
        })->chunkById(100, function ($events) use (&$failed): void {
            foreach ($events as $event) {
                if (! $this->process($event->id)) {
                    $failed++;
                }
            }
        });

        WebhookEvent::query()->where('status', WebhookEventStatus::Processed)
            ->where('processed_at', '<=', now()->subDays((int) config('testimonials.retention.webhook_payload_days')))
            ->whereNotNull('payload')->update(['payload' => null]);

        return $failed;
    }
}
