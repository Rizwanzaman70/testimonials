<?php

use App\Enums\FieldType;
use App\Models\Space;
use App\Models\SpaceField;
use App\Models\Testimonial;
use App\Models\TestimonialValue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('the public Wall of Love exposes only eligible curated testimonials and orders favourites first', function () {
    $space = Space::factory()->create(['rating_enabled' => false]);
    $ordinary = Testimonial::factory()->for($space)->published()->create(['rating' => 4]);
    $favourite = Testimonial::factory()->for($space)->published()->favourite()->create(['rating' => 5]);
    Testimonial::factory()->for($space)->published()->hidden()->create();
    Testimonial::factory()->for($space)->published()->softDeleted()->create();
    Testimonial::factory()->for($space)->published()->create()->withdrawConsent();
    Testimonial::factory()->for($space)->consented()->create();
    Testimonial::factory()->for($space)->create();
    Testimonial::factory()->published()->create();

    $eligible = SpaceField::factory()->for($space)->predefined()->optional()->create();
    $eligible->forceFill(['show_on_wall' => true])->save();
    $private = SpaceField::factory()->for($space)->optional()->create();
    $private->forceFill(['show_on_wall' => true])->save();
    $unselected = SpaceField::factory()->for($space)->predefined('website', FieldType::Url)->optional()->create();

    TestimonialValue::factory()->for($favourite)->for($eligible)->create(['value' => 'Public company']);
    TestimonialValue::factory()->for($favourite)->for($private)->create(['value' => 'Private answer']);
    TestimonialValue::factory()->for($favourite)->for($unselected)->create(['value' => 'https://example.test/private']);

    $this->get(route('wall.show', $space->public_id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public-display/wall')
            ->has('testimonials', 2)
            ->where('testimonials.0.name', $favourite->name)
            ->where('testimonials.1.name', $ordinary->name)
            ->where('testimonials.0.rating', null)
            ->has('testimonials.0.answers', 1)
            ->where('testimonials.0.answers.0.text', 'Public company')
            ->missing('testimonials.0.email')
            ->missing('testimonials.0.id')
            ->missing('testimonials.0.consented_at')
            ->missing('auth')
            ->missing('switcherSpaces')
            ->missing('public_id'));
});

test('Wall of Love settings require ownership and reject fields from another space', function () {
    $space = Space::factory()->create();
    $other = Space::factory()->create();
    $field = SpaceField::factory()->for($space)->predefined()->optional()->create();
    $foreign = SpaceField::factory()->for($other)->predefined()->optional()->create();
    $url = route('spaces.wall-of-love.update', $space);

    $this->actingAs($other->user)->patch($url, ['fields' => [$field->id]])->assertForbidden();
    $this->actingAs($space->user)->patch($url, ['fields' => [$foreign->id]])->assertSessionHasErrors('fields');
    $this->patch($url, ['fields' => [$field->id]])->assertRedirect();
    expect($field->fresh()->show_on_wall)->toBeTrue();
    $this->get(route('spaces.wall-of-love.index', $space))->assertInertia(fn (Assert $page) => $page
        ->component('spaces/wall-of-love')
        ->where('fields.0.selected', true));

    $this->patch($url, ['fields' => []])->assertRedirect();
    expect($field->fresh()->show_on_wall)->toBeFalse();
});

test('a public photo stops being served when the selected field or testimonial loses eligibility', function () {
    Storage::fake('local');
    $space = Space::factory()->create();
    $testimonial = Testimonial::factory()->for($space)->published()->create();
    $field = SpaceField::factory()->for($space)->predefined('avatar', FieldType::Image)->optional()->create();
    $field->forceFill(['show_on_wall' => true])->save();
    $path = 'testimonial-avatars/46d187b7-3139-49a7-90ea-35cb76c4a672.png';
    Storage::disk('local')->put($path, 'private photo');
    $answer = TestimonialValue::factory()->for($testimonial)->for($field)->create(['value' => $path]);

    $url = route('wall.photo', [$space->public_id, $answer->id]);
    $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');

    $field->forceFill(['show_on_wall' => false])->save();
    $this->get($url)->assertNotFound();
    $field->forceFill(['show_on_wall' => true])->save();
    $testimonial->withdrawConsent();
    $this->get($url)->assertNotFound();
    Storage::disk('local')->assertExists($path);
});

test('archived and deleted Spaces have no public Wall of Love', function () {
    $archived = Space::factory()->archived()->create();
    $deleted = Space::factory()->softDeleted()->create();

    foreach ([$archived, $deleted] as $space) {
        $this->get(route('wall.show', $space->public_id))->assertNotFound();
    }
});
