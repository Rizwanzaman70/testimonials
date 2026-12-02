<?php

namespace Database\Factories;

use App\Enums\WebhookEventStatus;
use App\Models\WebhookEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WebhookEvent>
 */
class WebhookEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'stripe_event_id' => 'evt_'.fake()->unique()->bothify('??????????'),
            'type' => 'customer.subscription.updated',
            'payload' => [
                'id' => 'evt_'.fake()->bothify('??????????'),
                'object' => 'event',
            ],
            'status' => WebhookEventStatus::Pending,
            'received_at' => now(),
            'processed_at' => null,
            'attempts' => 0,
            'last_error' => null,
        ];
    }

    /**
     * Indicate that the event has been processed successfully.
     */
    public function processed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => WebhookEventStatus::Processed,
            'processed_at' => now(),
            'attempts' => 1,
        ]);
    }

    /**
     * Indicate that processing the event failed.
     */
    public function failed(string $lastError = 'Processing failed.'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => WebhookEventStatus::Failed,
            'attempts' => 1,
            'last_error' => $lastError,
        ]);
    }
}
