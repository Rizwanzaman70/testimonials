<?php

namespace App\Models;

use App\Enums\WebhookEventStatus;
use Database\Factories\WebhookEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $stripe_event_id
 * @property string $type
 * @property array<string, mixed>|null $payload
 * @property WebhookEventStatus $status
 * @property Carbon $received_at
 * @property Carbon|null $processed_at
 * @property int $attempts
 * @property string|null $last_error
 */
#[Fillable([
    'stripe_event_id',
    'type',
    'payload',
    'status',
    'received_at',
    'processed_at',
    'attempts',
    'last_error',
])]
class WebhookEvent extends Model
{
    /** @use HasFactory<WebhookEventFactory> */
    use HasFactory;

    /**
     * The payload keys whose values are removed before the payload is stored.
     *
     * These are matched case-insensitively against the key of every nested
     * object, at any depth, so a customer address nested several levels inside
     * the event body is removed just as a top-level one is.
     *
     * @var list<string>
     */
    protected const redactedKeys = [
        'email',
        'email_address',
        'customer_email',
        'receipt_email',
        'phone',
        'phone_number',
        'telephone',
        'address',
        'billing_address',
        'shipping_address',
        'billing_details',
        'shipping_details',
        'card',
        'card_number',
        'cvc',
        'cvv',
        'account_number',
        'routing_number',
        'iban',
        'sort_code',
        'client_secret',
        'secret',
        'api_key',
        'signing_secret',
        'password',
        'token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'status' => WebhookEventStatus::class,
            'received_at' => 'datetime',
            'processed_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }

    /**
     * Remove personal data and credentials from a webhook payload.
     *
     * The walk is recursive: every nested object and list is visited, and any
     * key whose name matches a known personal-data or credential key has its
     * value dropped entirely rather than masked. A payload that is already
     * free of those keys is returned unchanged.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public static function redactPayload(array $payload): array
    {
        $redacted = [];

        foreach ($payload as $key => $value) {
            if (in_array(strtolower($key), self::redactedKeys, true)) {
                continue;
            }

            $redacted[$key] = match (true) {
                is_array($value) => self::redactPayload($value),
                default => $value,
            };
        }

        return $redacted;
    }

    /**
     * Redact the payload before it reaches the database.
     */
    protected static function booted(): void
    {
        static::saving(function (WebhookEvent $event): void {
            if (is_array($event->payload)) {
                $event->payload = static::redactPayload($event->payload);
            }
        });
    }
}
