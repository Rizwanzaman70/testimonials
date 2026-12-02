<?php

namespace Database\Factories;

use App\Enums\FieldLifecycle;
use App\Enums\FieldMode;
use App\Enums\FieldType;
use App\Models\Space;
use App\Models\SpaceField;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SpaceField>
 */
class SpaceFieldFactory extends Factory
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
            'label' => fake()->words(2, true),
            'field_type' => FieldType::ShortText,
            'is_predefined' => false,
            'mode' => FieldMode::Off,
            'display_order' => fake()->numberBetween(0, 100),
            'is_public_displayable' => false,
            'lifecycle' => FieldLifecycle::Active,
        ];
    }

    /**
     * Indicate that the field is one of the predefined fields.
     */
    public function predefined(string $key = 'company', FieldType $type = FieldType::ShortText): static
    {
        return $this->state(fn (array $attributes) => [
            'field_key' => $key,
            'field_type' => $type,
            'is_predefined' => true,
            'is_public_displayable' => true,
        ]);
    }

    /**
     * Indicate that the field collects an optional answer.
     */
    public function optional(): static
    {
        return $this->state(fn (array $attributes) => [
            'mode' => FieldMode::Optional,
        ]);
    }

    /**
     * Indicate that the field collects a required answer.
     */
    public function required(): static
    {
        return $this->state(fn (array $attributes) => [
            'mode' => FieldMode::Required,
        ]);
    }

    /**
     * Indicate that the field has been retired.
     */
    public function retired(): static
    {
        return $this->state(fn (array $attributes) => [
            'lifecycle' => FieldLifecycle::Retired,
        ]);
    }
}
