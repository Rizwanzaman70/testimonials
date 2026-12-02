<?php

namespace Database\Factories;

use App\Models\Embed;
use App\Models\EmbedFieldVisibility;
use App\Models\SpaceField;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmbedFieldVisibility>
 */
class EmbedFieldVisibilityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * The field definition is always created inside the embed's own space,
     * because the composite foreign keys bind the row to both of its parents by
     * their space reference and would reject a cross-space row outright.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'embed_id' => Embed::factory(),
            'space_field_id' => fn (array $attributes): int => SpaceField::factory()
                ->create([
                    'space_id' => Embed::query()
                        ->whereKey($attributes['embed_id'])
                        ->firstOrFail()
                        ->space_id,
                ])
                ->id,
            'visible' => false,
        ];
    }

    /**
     * Indicate that the embed displays the field's answers.
     */
    public function visible(): static
    {
        return $this->state(fn (array $attributes) => [
            'visible' => true,
        ]);
    }
}
