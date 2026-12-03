<?php

use App\Enums\FieldType;
use App\Models\Plan;
use App\Models\Space;
use App\Models\SpaceField;
use App\Models\Testimonial;
use App\Models\TestimonialValue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('the inbox searches each contact and text field within the space and paginates newest first', function () {
    $space = Space::factory()->create();
    $older = Testimonial::factory()->for($space)->create(['name' => 'Matched person', 'created_at' => now()->subDay()]);
    $middle = Testimonial::factory()->for($space)->create(['email' => 'matched@example.test']);
    $newer = Testimonial::factory()->for($space)->create(['text' => 'Matched text']);
    Testimonial::factory()->create(['name' => 'Matched outsider']);
    Testimonial::factory()->for($space)->softDeleted()->create(['name' => 'Matched deleted']);
    Testimonial::factory()->for($space)->count(12)->create(['name' => 'Matched result', 'created_at' => now()->subDays(2)]);

    $this->actingAs($space->user)
        ->get(route('spaces.inbox', [$space, 'search' => 'matched']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('spaces/inbox')
            ->where('testimonials.total', 15)
            ->has('testimonials.data', 12)
            ->where('testimonials.data.0.id', $newer->id)
            ->where('testimonials.data.1.id', $middle->id)
            ->where('testimonials.data.2.id', $older->id));

    $this->get(route('spaces.inbox', [$space, 'search' => 'matched', 'page' => 2]))
        ->assertInertia(fn (Assert $page) => $page->where('testimonials.current_page', 2)->has('testimonials.data', 3));
});

test('filters use independent moderation flags and historical answers are visible', function () {
    $space = Space::factory()->create();
    $selected = Testimonial::factory()->for($space)->published()->hidden()->favourite()->create(['rating' => 4]);
    $visible = Testimonial::factory()->for($space)->create();
    $field = SpaceField::factory()->for($space)->retired()->create(['label' => 'Historical answer']);
    TestimonialValue::factory()->for($selected)->for($field)->create(['value' => 'Retained answer']);

    $this->actingAs($space->user);
    foreach (['hidden', 'favourites', 'wall-of-love'] as $filter) {
        $this->get(route('spaces.inbox', [$space, 'filter' => $filter]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('testimonials.data', 1)
                ->where('testimonials.data.0.id', $selected->id)
                ->where('testimonials.data.0.rating', 4)
                ->where('testimonials.data.0.answers.0.label', 'Historical answer')
                ->where('testimonials.data.0.answers.0.text', 'Retained answer'));
    }

    $this->get(route('spaces.inbox', [$space, 'filter' => 'visible']))
        ->assertInertia(fn (Assert $page) => $page->has('testimonials.data', 1)->where('testimonials.data.0.id', $visible->id));
});

test('management and photo routes enforce space ownership and record membership', function () {
    Storage::fake('local');
    $space = Space::factory()->create();
    $other = Space::factory()->create();
    $testimonial = Testimonial::factory()->for($space)->create();
    $field = SpaceField::factory()->for($space)->predefined('avatar', FieldType::Image)->create();
    $path = 'testimonial-avatars/46d187b7-3139-49a7-90ea-35cb76c4a672.png';
    $answer = TestimonialValue::factory()->for($testimonial)->for($field)->create(['value' => $path]);
    Storage::disk('local')->put($path, 'private photo');

    $photo = route('spaces.inbox.photo', [$space, $testimonial, $answer]);
    $update = route('spaces.inbox.update', [$space, $testimonial]);

    $this->actingAs($other->user)->get($photo)->assertForbidden();
    $this->patch($update, ['operation' => 'delete'])->assertForbidden();
    $this->patch(route('spaces.inbox.update', [$other, $testimonial]), ['operation' => 'delete'])->assertNotFound();
    $this->get(route('spaces.inbox.photo', [$other, $testimonial, $answer]))->assertNotFound();

    $this->actingAs($space->user)->get($photo)->assertOk()->assertHeader('Content-Type', 'image/png');
    $this->get(route('spaces.inbox', $space))->assertInertia(fn (Assert $page) => $page
        ->where('testimonials.data.0.answers.0.image_url', $photo)
        ->where('testimonials.data.0.answers.0.text', null));
    $this->patch($update, ['operation' => 'delete'])->assertRedirect();
    Storage::disk('local')->assertExists($path);
    $this->assertModelExists($answer);
});

test('moderation and edits preserve provenance and withdrawn consent', function () {
    $space = Space::factory()->create();
    $testimonial = Testimonial::factory()->for($space)->consented()->create();
    $unconsented = Testimonial::factory()->for($space)->create();
    $url = route('spaces.inbox.update', [$space, $testimonial]);
    $original = $testimonial->fresh()->only(['consented_at', 'consent_text_version', 'created_at']);
    $edit = ['operation' => 'edit', 'name' => 'Updated name', 'email' => 'Updated@Example.test', 'text' => 'Updated text'];
    $this->actingAs($space->user);

    $this->patch($url, [...$edit, 'consented_at' => null])->assertSessionHasErrors('operation');
    $this->patch($url, [...$edit, 'email' => 'invalid'])->assertSessionHasErrors('email');
    $this->patch($url, $edit)->assertSessionHasNoErrors();
    expect($testimonial->refresh()->email_normalized)->toBe('updated@example.test')
        ->and($testimonial->text)->toBe('Updated text');

    foreach (['favourite' => 'is_favourite', 'hide' => 'is_hidden', 'wall-of-love' => 'is_wall_of_love'] as $operation => $column) {
        foreach ([true, false, true] as $enabled) {
            $this->patch($url, ['operation' => $operation, 'enabled' => $enabled])->assertSessionHasNoErrors();
            expect($testimonial->refresh()->getAttribute($column))->toBe($enabled);
        }
    }

    $this->patch(route('spaces.inbox.update', [$space, $unconsented]), ['operation' => 'wall-of-love', 'enabled' => true])
        ->assertSessionHasErrors('operation');
    $this->patch($url, ['operation' => 'withdraw'])->assertSessionHasNoErrors();
    $withdrawn = $testimonial->refresh()->consent_withdrawn_at;
    $this->travel(1)->minute();
    $this->patch($url, ['operation' => 'withdraw'])->assertSessionHasNoErrors();
    expect($withdrawn)->not->toBeNull()
        ->and($testimonial->refresh()->consent_withdrawn_at?->equalTo($withdrawn))->toBeTrue()
        ->and($testimonial->only(array_keys($original)))->toEqual($original)
        ->and($testimonial->is_wall_of_love)->toBeTrue();

    $this->patch($url, ['operation' => 'wall-of-love', 'enabled' => false])->assertSessionHasNoErrors();
    $this->patch($url, ['operation' => 'wall-of-love', 'enabled' => true])->assertSessionHasErrors('operation');
});

test('restoration respects the current quota and recovery deadline', function () {
    Plan::factory()->free()->create(['max_testimonials_per_space' => 1]);
    $space = Space::factory()->create();
    $expired = Testimonial::factory()->for($space)->softDeleted()->create();
    $expired->forceFill(['deleted_at' => now()->subDays(31)])->save();
    $deleted = Testimonial::factory()->for($space)->published()->favourite()->hidden()->create();
    $active = Testimonial::factory()->for($space)->create();
    $url = route('spaces.inbox.update', [$space, $deleted]);
    $this->actingAs($space->user)->patch($url, ['operation' => 'delete'])->assertSessionHasNoErrors();
    $this->assertSoftDeleted($deleted);
    $this->get(route('spaces.inbox', [$space, 'filter' => 'deleted']))
        ->assertInertia(fn (Assert $page) => $page->has('testimonials.data', 1)->where('testimonials.data.0.id', $deleted->id));

    $this->patch(route('spaces.inbox.update', [$space, $expired]), ['operation' => 'restore'])->assertSessionHasErrors('operation');
    $this->patch($url, ['operation' => 'restore'])->assertSessionHasErrors('operation');
    $this->assertSoftDeleted($deleted);

    $this->patch(route('spaces.inbox.update', [$space, $active]), ['operation' => 'delete'])->assertSessionHasNoErrors();
    $this->patch($url, ['operation' => 'restore'])->assertSessionHasNoErrors();
    expect($deleted->refresh()->trashed())->toBeFalse()
        ->and($deleted->is_favourite)->toBeTrue()
        ->and($deleted->is_hidden)->toBeTrue()
        ->and($deleted->is_wall_of_love)->toBeTrue()
        ->and($deleted->consented_at)->not->toBeNull();
});
