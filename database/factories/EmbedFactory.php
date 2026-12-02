<?php

namespace Database\Factories;

use App\Enums\EmbedLayout;
use App\Enums\EmbedThemeMode;
use App\Models\Embed;
use App\Models\Space;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Embed>
 */
class EmbedFactory extends Factory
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
            'name' => fake()->words(2, true),
            'layout' => EmbedLayout::Masonry,
            'theme_mode' => EmbedThemeMode::Light,
            'background_color' => '#ffffff',
            'animation_enabled' => false,
            'spacing_preset' => 'comfortable',
            'card_style' => 'elevated',
            'item_limit' => config('testimonials.embeds.item_limit.default'),
            'display_options' => [
                'show_rating' => false,
            ],
        ];
    }

    /**
     * Indicate that the embed renders as a carousel.
     */
    public function carousel(): static
    {
        return $this->state(fn (array $attributes) => [
            'layout' => EmbedLayout::Carousel,
        ]);
    }

    /**
     * Indicate that the embed uses the dark colour mode.
     */
    public function dark(): static
    {
        return $this->state(fn (array $attributes) => [
            'theme_mode' => EmbedThemeMode::Dark,
        ]);
    }
}
