<?php

use App\Models\Embed;
use App\Models\EmbedFieldVisibility;
use App\Models\Plan;
use App\Models\PlanStripePrice;
use App\Models\Space;
use App\Models\SpaceField;
use App\Models\Subscription;
use App\Models\Testimonial;
use App\Models\TestimonialValue;
use App\Models\User;
use App\Models\WebhookEvent;
use Illuminate\Support\Facades\Schema;

it('excludes another account records from a testimonial query', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();

    $mine = Testimonial::factory()->for(Space::factory()->for($owner))->create();
    Testimonial::factory()->for(Space::factory()->for($other))->create();

    expect(Testimonial::query()->ownedBy($owner)->pluck('id')->all())->toBe([$mine->id]);
});

it('excludes another account records from a space field query', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();

    $mine = SpaceField::factory()->for(Space::factory()->for($owner))->create();
    SpaceField::factory()->for(Space::factory()->for($other))->create();

    expect(SpaceField::query()->ownedBy($owner)->pluck('id')->all())->toBe([$mine->id]);
});

it('excludes another account records from an embed query', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();

    $mine = Embed::factory()->for(Space::factory()->for($owner))->create();
    Embed::factory()->for(Space::factory()->for($other))->create();

    expect(Embed::query()->ownedBy($owner)->pluck('id')->all())->toBe([$mine->id]);
});

it('excludes another account records from a testimonial value query', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();

    $mineSpace = Space::factory()->for($owner)->create();
    $mineTestimonial = Testimonial::factory()->for($mineSpace)->create();
    $mineField = SpaceField::factory()->for($mineSpace)->create();
    $mine = TestimonialValue::factory()->create([
        'testimonial_id' => $mineTestimonial->id,
        'space_field_id' => $mineField->id,
    ]);

    $otherSpace = Space::factory()->for($other)->create();
    $otherTestimonial = Testimonial::factory()->for($otherSpace)->create();
    $otherField = SpaceField::factory()->for($otherSpace)->create();
    TestimonialValue::factory()->create([
        'testimonial_id' => $otherTestimonial->id,
        'space_field_id' => $otherField->id,
    ]);

    expect(TestimonialValue::query()->ownedBy($owner)->pluck('id')->all())->toBe([$mine->id]);
});

it('excludes another account records from an embed field visibility query', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();

    $mineSpace = Space::factory()->for($owner)->create();
    $mineEmbed = Embed::factory()->for($mineSpace)->create();
    $mineField = SpaceField::factory()->for($mineSpace)->create();
    $mine = EmbedFieldVisibility::factory()->create([
        'embed_id' => $mineEmbed->id,
        'space_field_id' => $mineField->id,
    ]);

    $otherSpace = Space::factory()->for($other)->create();
    $otherEmbed = Embed::factory()->for($otherSpace)->create();
    $otherField = SpaceField::factory()->for($otherSpace)->create();
    EmbedFieldVisibility::factory()->create([
        'embed_id' => $otherEmbed->id,
        'space_field_id' => $otherField->id,
    ]);

    expect(EmbedFieldVisibility::query()->ownedBy($owner)->pluck('id')->all())->toBe([$mine->id]);
});

it('stores no user ownership column on the child tables', function () {
    foreach (['testimonials', 'testimonial_values', 'space_fields', 'embeds', 'embed_field_visibility'] as $table) {
        expect(Schema::hasColumn($table, 'user_id'))->toBeFalse();
    }
});

it('resolves the spaces of a user', function () {
    $user = User::factory()->create();
    $space = Space::factory()->for($user)->create();

    expect($user->spaces()->pluck('id')->all())->toBe([$space->id]);
});

it('resolves the plan of a subscription', function () {
    $plan = Plan::factory()->create();
    $user = User::factory()->create();

    $subscription = new Subscription;
    $subscription->forceFill([
        'user_id' => $user->id,
        'type' => 'default',
        'stripe_id' => 'sub_ownership_scope',
        'stripe_status' => 'active',
        'plan_id' => $plan->id,
    ])->save();

    expect($subscription->fresh()->plan->is($plan))->toBeTrue();
});

it('exposes no password or secret field on a new model', function () {
    $models = [
        Plan::class,
        PlanStripePrice::class,
        Space::class,
        SpaceField::class,
        Testimonial::class,
        TestimonialValue::class,
        Embed::class,
        EmbedFieldVisibility::class,
        WebhookEvent::class,
    ];

    foreach ($models as $model) {
        $instance = new $model;

        $hidden = $instance->getHidden();

        foreach (['password', 'secret', 'two_factor_secret'] as $field) {
            expect($hidden)->not->toContain($field);
        }
    }
});
