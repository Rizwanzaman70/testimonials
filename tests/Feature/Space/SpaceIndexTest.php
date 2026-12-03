<?php

use App\Enums\SpaceStatus;
use App\Models\Space;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

it('redirects a guest to the login page', function () {
    $response = $this->get(route('spaces.index'));

    $response->assertRedirect(route('login'));
});

it('redirects an unverified account to the verification notice', function () {
    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)->get(route('spaces.index'));

    $response->assertRedirect(route('verification.notice'));
});

it('lists the active spaces the owner owns', function () {
    $user = User::factory()->create();
    $space = Space::factory()->for($user)->create(['title' => 'Acme Testimonials']);

    $response = $this->actingAs($user)->get(route('spaces.index'));

    $response->assertOk();

    $response->assertInertia(fn (AssertableInertia $page) => $page
        ->component('spaces/index')
        ->has('spaces', 1)
        ->where('spaces.0.id', $space->getKey())
        ->where('spaces.0.title', 'Acme Testimonials')
    );
});

it('does not list a deleted space', function () {
    $user = User::factory()->create();
    Space::factory()->for($user)->softDeleted()->create();

    $response = $this->actingAs($user)->get(route('spaces.index'));

    $response->assertOk();
    $response->assertInertia(fn (AssertableInertia $page) => $page
        ->component('spaces/index')
        ->has('spaces', 0)
    );
});

it('does not list the space of another account', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    Space::factory()->for($other)->create(['title' => 'Someone Elses Space']);

    $response = $this->actingAs($user)->get(route('spaces.index'));

    $response->assertOk();
    $response->assertInertia(fn (AssertableInertia $page) => $page
        ->component('spaces/index')
        ->has('spaces', 0)
    );
});

it('reports the number of archived spaces without listing them', function () {
    $user = User::factory()->create();
    Space::factory()->for($user)->archived()->create();
    Space::factory()->for($user)->archived()->create();
    Space::factory()->for($user)->create();

    $response = $this->actingAs($user)->get(route('spaces.index'));

    $response->assertOk();
    $response->assertInertia(fn (AssertableInertia $page) => $page
        ->component('spaces/index')
        ->where('archivedCount', 2)
        ->has('spaces', 1)
    );
});

it('reports no archived spaces when there are none', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('spaces.index'));

    $response->assertOk();
    $response->assertInertia(fn (AssertableInertia $page) => $page
        ->component('spaces/index')
        ->where('archivedCount', 0)
    );
});

it('shows the public collection url of a space', function () {
    $user = User::factory()->create();
    Space::factory()->for($user)->create(['slug' => 'acme-testimonials']);

    $response = $this->actingAs($user)->get(route('spaces.index'));

    $response->assertOk();
    $response->assertInertia(fn (AssertableInertia $page) => $page
        ->component('spaces/index')
        ->where('spaces.0.slug', 'acme-testimonials')
        ->where('spaces.0.public_url', fn (string $url): bool => str_ends_with($url, '/s/acme-testimonials'))
    );
});

it('does not list an archived space among the active ones', function () {
    $user = User::factory()->create();
    Space::factory()->for($user)->archived()->create(['title' => 'Archived']);

    $response = $this->actingAs($user)->get(route('spaces.index'));

    $response->assertOk();
    $response->assertInertia(fn (AssertableInertia $page) => $page
        ->has('spaces', 0)
    );
});

it('reports the status of each listed space', function () {
    $user = User::factory()->create();
    Space::factory()->for($user)->create(['status' => SpaceStatus::Active]);

    $response = $this->actingAs($user)->get(route('spaces.index'));

    $response->assertOk();
    $response->assertInertia(fn (AssertableInertia $page) => $page
        ->where('spaces.0.status', SpaceStatus::Active->value)
    );
});

it('links active spaces to their collection page after a slug edit', function () {
    $user = User::factory()->create();
    $space = Space::factory()->for($user)->create(['slug' => 'acme-testimonials']);
    $space->update(['slug' => 'updated-acme']);

    $response = $this->actingAs($user)->get(route('spaces.index'));

    $response->assertOk();
    $response->assertInertia(fn (AssertableInertia $page) => $page
        ->where('spaces.0.can_visit', true)
        ->where('spaces.0.public_url', route('collection.show', 'updated-acme'))
    );
    $this->get(route('collection.show', 'updated-acme'))->assertOk();
    $this->get(route('collection.show', 'acme-testimonials'))->assertNotFound();
});
