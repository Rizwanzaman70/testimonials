<?php

namespace Database\Factories;

use App\Models\Space;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Testimonial>
 */
class TestimonialFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'space_id' => Space::factory(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'text' => fake()->sentence(12),
            'rating' => null,
            'consented_at' => null,
            'consent_text_version' => null,
            'is_favourite' => false,
            'is_wall_of_love' => false,
            'is_hidden' => false,
        ];
    }

    /**
     * Indicate that the respondent granted public-display consent.
     */
    public function consented(): static
    {
        return $this->state(fn (array $attributes) => [
            'consented_at' => now(),
            'consent_text_version' => config('testimonials.disclosure.current_version'),
        ]);
    }

    /**
     * Indicate that the respondent's consent has been withdrawn.
     */
    public function withdrawn(): static
    {
        return $this->state(fn (array $attributes) => [
            'consented_at' => now(),
            'consent_text_version' => config('testimonials.disclosure.current_version'),
            'consent_withdrawn_at' => now(),
        ]);
    }

    /**
     * Indicate that the testimonial is a favourite.
     */
    public function favourite(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_favourite' => true,
        ]);
    }

    /**
     * Indicate that the testimonial is selected for the Wall of Love.
     */
    public function wallOfLove(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_wall_of_love' => true,
        ]);
    }

    /**
     * Indicate that the testimonial is hidden from public surfaces.
     */
    public function hidden(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_hidden' => true,
        ]);
    }

    /**
     * Indicate that the testimonial is published on the public surfaces.
     *
     * This is the convenience state for a testimonial that satisfies every
     * condition of the canonical visibility predicate except the state of its
     * parent space: consent has been granted, consent has not been withdrawn,
     * the testimonial is selected for the Wall of Love, it is not hidden, and
     * it is not deleted. The parent space must be active for the testimonial
     * to be publicly visible.
     */
    public function published(): static
    {
        return $this->consented()->wallOfLove();
    }

    /**
     * Indicate that the testimonial is marked as deleted.
     *
     * The deletion marker is produced through the model's native soft-deletion
     * trait so that the stored `deleted_at` and the query scope agree.
     */
    public function softDeleted(): static
    {
        return $this->afterCreating(function (Testimonial $testimonial): void {
            $testimonial->delete();
        });
    }
}
