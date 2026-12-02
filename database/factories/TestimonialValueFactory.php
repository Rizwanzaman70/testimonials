<?php

namespace Database\Factories;

use App\Models\SpaceField;
use App\Models\Testimonial;
use App\Models\TestimonialValue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TestimonialValue>
 */
class TestimonialValueFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * The field definition is always created inside the testimonial's own space,
     * because the composite foreign keys bind the answer to both of its parents
     * by their space reference and would reject a cross-space answer outright.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'testimonial_id' => Testimonial::factory(),
            'space_field_id' => fn (array $attributes): int => SpaceField::factory()
                ->create([
                    'space_id' => Testimonial::query()
                        ->whereKey($attributes['testimonial_id'])
                        ->firstOrFail()
                        ->space_id,
                ])
                ->id,
            'value' => fake()->sentence(4),
        ];
    }

    /**
     * Indicate that the answer holds no value.
     */
    public function empty(): static
    {
        return $this->state(fn (array $attributes) => [
            'value' => null,
        ]);
    }
}
