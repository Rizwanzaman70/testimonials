<?php

it('lists the three theme slugs', function () {
    expect(array_keys(config('testimonials.themes')))
        ->toBe(['minimal', 'bold', 'classic']);
});

it('defines a token set for every theme', function () {
    foreach (config('testimonials.themes') as $slug => $theme) {
        expect($theme)->toHaveKeys(['label', 'tokens'])
            ->and($theme['tokens'])->toHaveKeys([
                'background',
                'surface',
                'text',
                'muted_text',
                'accent',
                'border',
                'font_family',
                'border_radius',
                'shadow',
            ]);
    }
});

it('exposes every respondent field limit', function () {
    expect(config('testimonials.fields'))->toBe([
        'max_custom_fields_per_space' => 10,
        'max_label_length' => 60,
        'max_answer_length' => 2000,
        'max_short_answer_length' => 255,
        'max_predefined_fields' => 6,
    ]);
});

it('exposes the free and pro plan definitions', function () {
    expect(config('testimonials.plans.free'))->toMatchArray([
        'name' => 'Free',
        'slug' => 'free',
        'price_amount' => 0,
        'max_spaces' => 3,
        'max_testimonials_per_space' => 100,
    ])->and(config('testimonials.plans.pro'))->toMatchArray([
        'name' => 'Pro',
        'slug' => 'pro',
        'price_amount' => 999,
        'max_spaces' => 25,
        'max_testimonials_per_space' => 1000,
    ]);
});

it('exposes the retention, analytics and rate limit configuration', function () {
    expect(config('testimonials.retention.recovery_days'))->toBeInt()
        ->and(config('testimonials.retention.webhook_payload_days'))->toBeInt()
        ->and(config('testimonials.analytics.presets'))->toContain('last_30_days')
        ->and(config('testimonials.analytics.granularity.daily_max_days'))->toBe(31)
        ->and(config('testimonials.rate_limits.per_ip_per_hour'))->toBe(10)
        ->and(config('testimonials.rate_limits.per_ip_email_per_hour'))->toBe(3);
});

it('resolves the current disclosure version and its wording', function () {
    expect(config('testimonials.disclosure.versions'))
        ->toHaveKey('2026-11')
        ->and(config('testimonials.disclosure.versions.2026-11'))
        ->toBeString()
        ->and(config('testimonials.disclosure.current_version'))->toBe('2026-11');
});

it('exposes the stripe price configuration and expected values', function () {
    expect(config('testimonials.stripe.expected'))->toBe([
        'currency' => 'usd',
        'price_amount' => 999,
        'billing_interval' => 'month',
    ]);
});

it('resolves the dedicated stripe log channel', function () {
    expect(config('logging.channels.stripe'))->toHaveKeys([
        'driver',
        'path',
        'level',
        'days',
    ]);
});
