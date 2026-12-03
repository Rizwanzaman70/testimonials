<?php

use App\Models\Space;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('default login lands on the first active owned Space in title and ID order', function () {
    $owner = User::factory()->create();
    Space::factory()->for($owner)->create(['title' => 'Zulu']);
    $first = Space::factory()->for($owner)->create(['title' => 'Beta']);
    Space::factory()->for($owner)->create(['title' => 'Beta']);
    Space::factory()->for($owner)->archived()->create(['title' => 'Alpha']);
    Space::factory()->for($owner)->softDeleted()->create(['title' => 'Alpha']);
    Space::factory()->create(['title' => 'Alpha']);

    $this->post(route('login.store'), [
        'email' => $owner->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->get(route('dashboard'))->assertRedirect(route('spaces.dashboard', $first));
});

test('Fortify preserves an intended Space destination after login', function () {
    $owner = User::factory()->create();
    $space = Space::factory()->for($owner)->create();
    $intended = route('spaces.inbox', $space);

    $this->get($intended)->assertRedirect(route('login'));

    $this->post(route('login.store'), [
        'email' => $owner->email,
        'password' => 'password',
    ])->assertRedirect($intended);
});

test('the legacy dashboard preserves the verification flag on the Spaces fallback', function () {
    $owner = User::factory()->create();
    Space::factory()->for($owner)->archived()->create();
    Space::factory()->for($owner)->softDeleted()->create();

    $this->actingAs($owner)
        ->get(route('dashboard', ['verified' => 1]))
        ->assertRedirect(route('spaces.index', ['verified' => 1]));
});

test('the Space switcher lists only active owned Spaces and follows the current page', function () {
    $owner = User::factory()->create();
    $second = Space::factory()->for($owner)->create(['title' => 'Zulu']);
    $first = Space::factory()->for($owner)->create(['title' => 'Alpha']);
    Space::factory()->for($owner)->archived()->create();
    Space::factory()->for($owner)->softDeleted()->create();
    Space::factory()->create();

    $this->actingAs($owner)->get(route('spaces.index'))->assertInertia(fn (Assert $page) => $page
        ->component('spaces/index')
        ->where('switcherSpaces', [
            ['id' => $first->id, 'title' => $first->title],
            ['id' => $second->id, 'title' => $second->title],
        ])
        ->missing('space'));

    $this->get(route('spaces.dashboard', $second))->assertInertia(fn (Assert $page) => $page
        ->where('space.id', $second->id));

    $this->get(route('spaces.edit', $first))->assertInertia(fn (Assert $page) => $page
        ->component('spaces/edit')
        ->where('space.id', $first->id));
});

test('Space sections require a verified owner and an active Space', function (string $section) {
    $space = Space::factory()->create();
    $archived = Space::factory()->for($space->user)->archived()->create();
    $deleted = Space::factory()->for($space->user)->softDeleted()->create();
    $sectionRoute = 'spaces.'.$section;
    $url = route($sectionRoute, $space);

    $this->get($url)->assertRedirect(route('login'));
    $this->actingAs(User::factory()->unverified()->create())->get($url)
        ->assertRedirect(route('verification.notice'));
    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    $this->actingAs($space->user)->get(route($sectionRoute, $archived))->assertNotFound();
    $this->get(route($sectionRoute, $deleted))->assertNotFound();
    $this->get($url)->assertInertia(function (Assert $page) use ($space, $section): void {
        $page->where('space.id', $space->id);

        if ($section === 'inbox') {
            $page->component('spaces/inbox')->has('testimonials.data', 0);
        } elseif ($section === 'dashboard') {
            $page->component('spaces/dashboard')->where('analytics.total', 0);
        } else {
            $page->component('spaces/section')->where('section', ucfirst($section));
        }
    });
})->with(['dashboard', 'inbox', 'embed']);
