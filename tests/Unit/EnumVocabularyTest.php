<?php

use App\Enums\BillingInterval;
use App\Enums\EmbedLayout;
use App\Enums\EmbedThemeMode;
use App\Enums\FieldLifecycle;
use App\Enums\FieldMode;
use App\Enums\FieldType;
use App\Enums\SpaceStatus;
use App\Enums\WebhookEventStatus;

it('exposes exactly the documented space status values', function () {
    expect(array_column(SpaceStatus::cases(), 'value'))->toBe(['active', 'archived']);
});

it('exposes exactly the documented field type values', function () {
    expect(array_column(FieldType::cases(), 'value'))->toBe([
        'short_text',
        'long_text',
        'url',
        'email',
        'image',
        'social_profile',
    ]);
});

it('exposes exactly the documented field mode values', function () {
    expect(array_column(FieldMode::cases(), 'value'))->toBe(['off', 'optional', 'required']);
});

it('exposes exactly the documented field lifecycle values', function () {
    expect(array_column(FieldLifecycle::cases(), 'value'))->toBe(['active', 'retired']);
});

it('exposes exactly the documented embed layout values', function () {
    expect(array_column(EmbedLayout::cases(), 'value'))->toBe(['masonry', 'carousel']);
});

it('exposes exactly the documented embed theme mode values', function () {
    expect(array_column(EmbedThemeMode::cases(), 'value'))->toBe(['light', 'dark']);
});

it('exposes exactly the documented webhook event status values', function () {
    expect(array_column(WebhookEventStatus::cases(), 'value'))->toBe([
        'pending',
        'processing',
        'processed',
        'failed',
    ]);
});

it('exposes exactly the documented billing interval values', function () {
    expect(array_column(BillingInterval::cases(), 'value'))->toBe(['month']);
});
