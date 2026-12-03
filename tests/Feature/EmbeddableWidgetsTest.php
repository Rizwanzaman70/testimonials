<?php

use App\Enums\FieldType;
use App\Models\Embed;
use App\Models\Space;
use App\Models\SpaceField;
use App\Models\Testimonial;
use App\Models\TestimonialValue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function widgetSettings(array $overrides = []): array
{
    return array_replace([
        'name' => 'Homepage widget',
        'layout' => 'masonry',
        'theme_mode' => 'light',
        'background_color' => '#ffffff',
        'animation_enabled' => false,
        'spacing_preset' => 'comfortable',
        'card_style' => 'outlined',
        'item_limit' => 12,
        'show_rating' => false,
        'fields' => [],
    ], $overrides);
}

test('owners can create multiple widgets and update the configuration without changing public IDs', function () {
    $space = Space::factory()->create();
    $field = SpaceField::factory()->for($space)->predefined()->optional()->create();

    $this->actingAs($space->user)
        ->post(route('spaces.embeds.store', $space), widgetSettings(['fields' => [$field->id]]))
        ->assertRedirect(route('spaces.embed', $space));

    $first = $space->embeds()->firstOrFail();
    $publicId = $first->public_id;
    expect($first->embedFieldVisibility()->where('space_field_id', $field->id)->firstOrFail()->visible)->toBeTrue();

    $this->post(route('spaces.embeds.store', $space), widgetSettings(['name' => 'Second widget']))
        ->assertRedirect();
    expect($space->embeds()->count())->toBe(2);

    $this->patch(route('spaces.embeds.update', [$space, $first]), widgetSettings([
        'name' => 'Updated widget',
        'layout' => 'carousel',
        'theme_mode' => 'dark',
        'show_rating' => true,
    ]))->assertRedirect();
    expect($first->fresh()->public_id)->toBe($publicId)
        ->and($first->fresh()->layout->value)->toBe('carousel')
        ->and($first->fresh()->display_options['show_rating'])->toBeTrue()
        ->and($first->embedFieldVisibility()->count())->toBe(0);

    $this->get(route('spaces.embed', $space))->assertInertia(fn (Assert $page) => $page
        ->component('spaces/embed')
        ->has('embeds', 2)
        ->where('embeds.0.name', 'Updated widget'));

    $this->delete(route('spaces.embeds.destroy', [$space, $first]))->assertRedirect();
    $this->get(route('widget.show', $publicId))->assertNotFound();
});

test('widget writes reject invalid styling, private fields and cross-space references', function () {
    $space = Space::factory()->create();
    $other = Space::factory()->create();
    $foreignEmbed = Embed::factory()->for($other)->create();
    $foreign = SpaceField::factory()->for($other)->predefined()->optional()->create();
    $private = SpaceField::factory()->for($space)->optional()->create();
    $url = route('spaces.embeds.store', $space);

    $this->actingAs($other->user)->post($url, widgetSettings())->assertForbidden();
    $this->actingAs($space->user)->post($url, widgetSettings([
        'background_color' => 'red',
        'layout' => 'arbitrary',
        'item_limit' => 51,
    ]))->assertSessionHasErrors(['background_color', 'layout', 'item_limit']);

    foreach ([$foreign, $private] as $field) {
        $this->post($url, widgetSettings(['fields' => [$field->id]]))->assertSessionHasErrors('fields');
    }

    $this->patch(route('spaces.embeds.update', [$space, $foreignEmbed]), widgetSettings())->assertNotFound();
    $this->delete(route('spaces.embeds.destroy', [$space, $foreignEmbed]))->assertNotFound();
    expect($space->embeds()->count())->toBe(0);
});

test('guest widgets use saved settings and never expose private testimonial attributes', function () {
    $space = Space::factory()->create();
    $embed = Embed::factory()->for($space)->create(['display_options' => ['show_rating' => true]]);
    $field = SpaceField::factory()->for($space)->predefined()->optional()->create();
    $private = SpaceField::factory()->for($space)->optional()->create();
    $embed->embedFieldVisibility()->create(['space_field_id' => $field->id, 'visible' => true]);
    $embed->embedFieldVisibility()->create(['space_field_id' => $private->id, 'visible' => true]);
    $testimonial = Testimonial::factory()->for($space)->published()->create(['rating' => 5]);
    Testimonial::factory()->for($space)->published()->hidden()->create();
    Testimonial::factory()->for($space)->consented()->create();
    TestimonialValue::factory()->for($testimonial)->for($field)->create(['value' => 'Public company']);
    TestimonialValue::factory()->for($testimonial)->for($private)->create(['value' => 'Private answer']);

    $this->get(route('widget.show', [$embed->public_id, 'layout' => 'carousel', 'show_rating' => 0]))
        ->assertOk()
        ->assertHeader('Content-Security-Policy', 'frame-ancestors *')
        ->assertInertia(fn (Assert $page) => $page
            ->component('public-display/widget')
            ->where('settings.layout', 'masonry')
            ->has('testimonials', 1)
            ->where('testimonials.0.name', $testimonial->name)
            ->where('testimonials.0.text', $testimonial->text)
            ->where('testimonials.0.rating', 5)
            ->has('testimonials.0.answers', 1)
            ->where('testimonials.0.answers.0.text', 'Public company')
            ->missing('testimonials.0.email')
            ->missing('testimonials.0.id')
            ->missing('auth')
            ->missing('public_id'));

    $this->get(route('home'))->assertHeader('X-Frame-Options', 'SAMEORIGIN');
});

test('authenticated draft preview shares the widget renderer without saving settings', function () {
    $space = Space::factory()->create();
    $url = route('spaces.widget-preview', [$space, ...widgetSettings(['layout' => 'carousel', 'show_rating' => true])]);
    $this->get($url)->assertRedirect(route('login'));

    $this->actingAs($space->user)->get($url)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public-display/widget')
            ->where('settings.layout', 'carousel'));
    expect($space->embeds()->count())->toBe(0);
});

test('widget photo access is independently revoked by field selection and consent withdrawal', function () {
    Storage::fake('local');
    $space = Space::factory()->create();
    $embed = Embed::factory()->for($space)->create();
    $other = Embed::factory()->for($space)->create();
    $testimonial = Testimonial::factory()->for($space)->published()->create();
    $field = SpaceField::factory()->for($space)->predefined('avatar', FieldType::Image)->optional()->create();
    $visibility = $embed->embedFieldVisibility()->create(['space_field_id' => $field->id, 'visible' => true]);
    $path = 'testimonial-avatars/46d187b7-3139-49a7-90ea-35cb76c4a672.png';
    Storage::disk('local')->put($path, 'private photo');
    $answer = TestimonialValue::factory()->for($testimonial)->for($field)->create(['value' => $path]);

    $url = route('widget.photo', [$embed->public_id, $answer->id]);
    $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
    $this->get(route('widget.photo', [$other->public_id, $answer->id]))->assertNotFound();

    $visibility->update(['visible' => false]);
    $this->get($url)->assertNotFound();
    $visibility->update(['visible' => true]);
    $testimonial->withdrawConsent();
    $this->get($url)->assertNotFound();
    Storage::disk('local')->assertExists($path);
});

test('archived and deleted parent Spaces cannot serve widgets', function () {
    $archived = Space::factory()->archived()->create();
    $deleted = Space::factory()->softDeleted()->create();
    foreach ([$archived, $deleted] as $space) {
        $embed = Embed::factory()->for($space)->create();
        $this->get(route('widget.show', $embed->public_id))->assertNotFound();
    }
});
