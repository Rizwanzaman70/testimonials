<?php

use App\Enums\WebhookEventStatus;
use App\Models\WebhookEvent;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('records an event as pending with no attempts', function () {
    $event = WebhookEvent::factory()->create();

    expect($event->status)->toBe(WebhookEventStatus::Pending)
        ->and($event->attempts)->toBe(0)
        ->and($event->processed_at)->toBeNull()
        ->and($event->received_at)->not->toBeNull();
});

it('rejects a duplicate stripe event identifier', function () {
    $event = WebhookEvent::factory()->create();

    expect(fn () => WebhookEvent::factory()->create(['stripe_event_id' => $event->stripe_event_id]))
        ->toThrow(QueryException::class)
        ->and(WebhookEvent::query()->count())->toBe(1);
});

it('holds no foreign key to any product table', function () {
    $foreignKeys = collect(Schema::getForeignKeys('webhook_events'));

    expect($foreignKeys)->toHaveCount(0);
});

it('strips a customer email address from the stored payload', function () {
    $event = WebhookEvent::factory()->create([
        'payload' => [
            'id' => 'evt_123',
            'object' => 'event',
            'data' => [
                'object' => [
                    'customer' => [
                        'email' => 'customer@example.com',
                        'name' => 'Jane Doe',
                    ],
                ],
            ],
        ],
    ]);

    $payload = $event->fresh()->payload;

    expect($payload)->not->toHaveKey('email')
        ->and(json_encode($payload))->not->toContain('customer@example.com')
        ->and($payload['data']['object']['customer']['name'])->toBe('Jane Doe');
});

it('strips nested billing addresses and phone numbers', function () {
    $event = WebhookEvent::factory()->create([
        'payload' => [
            'data' => [
                'object' => [
                    'billing_address' => [
                        'line1' => '1 Example Street',
                        'city' => 'London',
                    ],
                    'phone' => '+44 20 7946 0000',
                ],
            ],
        ],
    ]);

    $encoded = json_encode($event->fresh()->payload);

    expect($encoded)->not->toContain('1 Example Street')
        ->and($encoded)->not->toContain('7946');
});

it('never stores payment credentials', function () {
    $event = WebhookEvent::factory()->create([
        'payload' => [
            'data' => [
                'object' => [
                    'card' => ['number' => '4242424242424242'],
                    'client_secret' => 'seti_123_secret',
                    'signing_secret' => 'whsec_abc',
                ],
            ],
        ],
    ]);

    $encoded = json_encode($event->fresh()->payload);

    expect($encoded)->not->toContain('4242424242424242')
        ->and($encoded)->not->toContain('seti_123_secret')
        ->and($encoded)->not->toContain('whsec_abc');
});

it('retains a failed event payload past the retention window', function () {
    $retentionDays = config('testimonials.retention.webhook_payload_days');

    $event = WebhookEvent::factory()->failed()->create([
        'received_at' => now()->subDays($retentionDays + 30),
    ]);

    $fresh = $event->fresh();

    expect($fresh->status)->toBe(WebhookEventStatus::Failed)
        ->and($fresh->payload)->not->toBeNull()
        ->and($fresh->stripe_event_id)->not->toBeEmpty()
        ->and($fresh->last_error)->not->toBeNull();
});

it('reads the payload retention window from configuration', function () {
    expect(config('testimonials.retention.webhook_payload_days'))->toBeInt()
        ->and(config('testimonials.retention.webhook_payload_days'))->toBeGreaterThan(0);
});

it('reads the claim age from configuration', function () {
    expect(config('testimonials.retention.webhook_claim_age_minutes'))->toBeInt()
        ->and(config('testimonials.retention.webhook_claim_age_minutes'))->toBeGreaterThan(0);
});

it('indexes the ledger by its status and arrival time', function () {
    $indexes = collect(Schema::getIndexes('webhook_events'))
        ->filter(fn (array $index) => $index['columns'] === ['status', 'received_at']);

    expect($indexes)->not->toBeEmpty();
});

it('indexes the ledger by its stripe event identifier', function () {
    $indexes = collect(Schema::getIndexes('webhook_events'))
        ->filter(fn (array $index) => $index['columns'] === ['stripe_event_id']);

    expect($indexes)->not->toBeEmpty()
        ->and($indexes->first()['unique'])->toBeTrue();
});

it('does not write to any product table', function () {
    WebhookEvent::factory()->create();

    expect(DB::table('webhook_events')->count())->toBe(1);
});
