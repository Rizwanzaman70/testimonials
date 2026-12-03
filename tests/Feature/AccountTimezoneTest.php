<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('the owner can change their analytics timezone without changing email verification', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner)->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page->component('settings/profile')->has('timezones'));

    $this->patch(route('profile.update'), [
        'name' => $owner->name,
        'email' => $owner->email,
        'timezone' => 'Asia/Dhaka',
    ])->assertSessionHasNoErrors();

    expect($owner->fresh()->timezone)->toBe('Asia/Dhaka')
        ->and($owner->fresh()->hasVerifiedEmail())->toBeTrue();
});

test('invalid timezone preferences do not overwrite the stored timezone', function () {
    $owner = User::factory()->create(['timezone' => 'UTC']);
    $this->actingAs($owner)->patch(route('profile.update'), [
        'name' => $owner->name,
        'email' => $owner->email,
        'timezone' => 'invalid-zone',
    ])->assertSessionHasErrors('timezone');

    expect($owner->fresh()->timezone)->toBe('UTC');
});
