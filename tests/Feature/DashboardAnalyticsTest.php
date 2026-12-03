<?php

use App\Models\Plan;
use App\Models\Space;
use App\Models\Testimonial;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('analytics counts account submissions without exposing other owners or deleted data', function () {
    $owner = User::factory()->create(['timezone' => 'Asia/Dhaka']);
    $space = Space::factory()->for($owner)->create();
    $archived = Space::factory()->for($owner)->archived()->create();
    $deleted = Space::factory()->for($owner)->softDeleted()->create();
    Plan::factory()->create(['slug' => 'free', 'max_spaces' => 3, 'max_testimonials_per_space' => 100]);

    Testimonial::factory()->for($space)->create(['email' => 'same@example.test', 'created_at' => now()->subDay()]);
    Testimonial::factory()->for($archived)->hidden()->create(['email' => 'SAME@example.test', 'created_at' => now()->subDay()]);
    Testimonial::factory()->for($space)->create(['created_at' => now()->subDays(60)]);
    Testimonial::factory()->for($space)->softDeleted()->create();
    Testimonial::factory()->for($deleted)->create();
    Testimonial::factory()->create();

    $this->actingAs($owner)->get(route('spaces.dashboard', $space))
        ->assertInertia(fn (Assert $page) => $page
            ->component('spaces/dashboard')
            ->where('analytics.total', 2)
            ->where('analytics.unique', 1)
            ->where('analytics.activeSpaces', 1)
            ->where('analytics.heldSpaces', 2)
            ->where('analytics.spaceTestimonials', 2)
            ->where('analytics.timezone', 'Asia/Dhaka')
            ->where('analytics.plan.maxSpaces', 3)
            ->has('analytics.series', 30));

    $this->get(route('analytics.overview', ['range' => 'all']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('analytics.total', 3)
            ->where('space', null));
});

test('custom dates and timezone control which submissions are counted', function () {
    $owner = User::factory()->create(['timezone' => 'Asia/Dhaka']);
    $space = Space::factory()->for($owner)->create();
    Testimonial::factory()->for($space)->create(['created_at' => '2026-01-02 17:59:00']);
    Testimonial::factory()->for($space)->create(['created_at' => '2026-01-02 18:01:00']);

    $this->actingAs($owner)->get(route('analytics.overview', [
        'range' => 'custom',
        'start' => '2026-01-03',
        'end' => '2026-01-03',
    ]))->assertInertia(fn (Assert $page) => $page
        ->where('analytics.total', 1)
        ->where('analytics.series', [['date' => '2026-01-03', 'count' => 1]]));

    $this->from(route('analytics.overview'))->get(route('analytics.overview', [
        'range' => 'custom',
        'start' => '2026-01-04',
        'end' => '2026-01-03',
    ]))->assertSessionHasErrors('end');
});

test('overview supports an empty account and requires authentication', function () {
    $this->get(route('analytics.overview'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())->get(route('analytics.overview'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('analytics.total', 0)
            ->where('analytics.unique', 0)
            ->where('analytics.activeSpaces', 0)
            ->has('analytics.series', 30));
});
