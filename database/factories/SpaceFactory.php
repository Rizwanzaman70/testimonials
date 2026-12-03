<?php

namespace Database\Factories;

use App\Enums\SpaceStatus;
use App\Models\Space;
use App\Models\SpaceField;
use App\Models\User;
use App\Support\PredefinedFields;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Space>
 */
class SpaceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(3),
            'subtitle' => fake()->sentence(6),
            'prompt' => fake()->sentence(8),
            'slug' => fake()->unique()->regexify('[a-z0-9]{8,16}'),
            'theme' => 'minimal',
            'rating_enabled' => false,
            'status' => SpaceStatus::Active,
        ];
    }

    /**
     * Indicate that the space is archived.
     */
    public function archived(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => SpaceStatus::Archived,
        ]);
    }

    /**
     * Indicate that the space is marked as deleted.
     *
     * The deletion marker is produced through the model's native soft-deletion
     * trait rather than by writing `deleted_at` directly, so that the stored
     * marker and the query scope agree and the slug release performed by the
     * model — with the original slug preserved in `deleted_slug` — happens too.
     */
    public function softDeleted(): static
    {
        return $this->afterCreating(function (Space $space): void {
            $space->delete();
        });
    }

    /**
     * Indicate that the space enables rating collection.
     */
    public function withRatingEnabled(): static
    {
        return $this->state(fn (array $attributes) => [
            'rating_enabled' => true,
        ]);
    }

    /**
     * Indicate that the space holds the six predefined field definitions.
     */
    public function withPredefinedFields(): static
    {
        return $this->afterCreating(function (Space $space): void {
            foreach (PredefinedFields::DEFINITIONS as $index => $field) {
                SpaceField::factory()->create([
                    'space_id' => $space->id,
                    ...PredefinedFields::attributes($field['key'], $index),
                ]);
            }
        });
    }
}
