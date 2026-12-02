<?php

use App\Models\SpaceField;
use App\Rules\HexColor;
use App\Rules\ReservedFieldKey;
use App\Rules\ReservedSlug;
use Illuminate\Support\Facades\Validator;

/*
|--------------------------------------------------------------------------
| Reserved slugs
|--------------------------------------------------------------------------
|
| A Space may not claim a slug that the application already serves, or that
| it reserves for one of its own route namespaces.
|
*/

it('rejects each reserved slug', function (string $slug) {
    $validator = Validator::make(
        ['slug' => $slug],
        ['slug' => [new ReservedSlug]],
    );

    expect($validator->fails())->toBeTrue();
})->with([
    's',
    'api',
    'admin',
    'login',
    'register',
    'dashboard',
    'billing',
    'embed',
    'assets',
    'up',
    'w',
    'widget',
]);

it('rejects a reserved slug regardless of its case', function () {
    $validator = Validator::make(
        ['slug' => 'Dashboard'],
        ['slug' => [new ReservedSlug]],
    );

    expect($validator->fails())->toBeTrue();
});

it('accepts an ordinary slug', function (string $slug) {
    $validator = Validator::make(
        ['slug' => $slug],
        ['slug' => [new ReservedSlug]],
    );

    expect($validator->fails())->toBeFalse();
})->with([
    'acme',
    'acme-corp',
    'widgetry',
    'embeds',
    'dashboarding',
    'my-api',
]);

it('reads the reserved slug list from a single configuration source', function () {
    $reserved = config('testimonials.reserved_slugs');

    expect($reserved)->toBeArray()
        ->and($reserved)->toContain('s', 'api', 'admin', 'login', 'register', 'dashboard', 'billing', 'embed', 'assets', 'up')
        ->and($reserved)->toContain('w', 'widget');
});

/*
|--------------------------------------------------------------------------
| Reserved field keys
|--------------------------------------------------------------------------
|
| A custom field may not claim a key that belongs to the six predefined
| respondent fields, to the mandatory testimonial core, or to one of the
| testimonial record's internal columns.
|
*/

it('rejects each of the six predefined field keys', function (string $key) {
    $validator = Validator::make(
        ['field_key' => $key],
        ['field_key' => [new ReservedFieldKey]],
    );

    expect($validator->fails())->toBeTrue();
})->with([
    'company',
    'avatar',
    'website',
    'linkedin',
    'twitter',
    'other_social',
]);

it('rejects a core testimonial column name as a field key', function (string $key) {
    $validator = Validator::make(
        ['field_key' => $key],
        ['field_key' => [new ReservedFieldKey]],
    );

    expect($validator->fails())->toBeTrue();
})->with([
    'name',
    'email',
    'email_normalized',
    'text',
    'rating',
]);

it('rejects an internal testimonial column name as a field key', function (string $key) {
    $validator = Validator::make(
        ['field_key' => $key],
        ['field_key' => [new ReservedFieldKey]],
    );

    expect($validator->fails())->toBeTrue();
})->with([
    'id',
    'space_id',
    'consented_at',
    'consent_text_version',
    'consent_withdrawn_at',
    'is_favourite',
    'is_wall_of_love',
    'is_hidden',
    'created_at',
    'updated_at',
    'deleted_at',
]);

it('rejects a reserved field key regardless of its case', function () {
    $validator = Validator::make(
        ['field_key' => 'Company'],
        ['field_key' => [new ReservedFieldKey]],
    );

    expect($validator->fails())->toBeTrue();
});

it('accepts an ordinary custom field key', function () {
    $validator = Validator::make(
        ['field_key' => 'job_title'],
        ['field_key' => [new ReservedFieldKey]],
    );

    expect($validator->fails())->toBeFalse();
});

it('reads the reserved field key list from a single configuration source', function () {
    $reserved = config('testimonials.reserved_field_keys');

    expect($reserved)->toBeArray()
        ->and($reserved)->toContain(
            'company',
            'avatar',
            'website',
            'linkedin',
            'twitter',
            'other_social',
            'name',
            'email',
            'email_normalized',
            'text',
            'rating',
        );
});

it('preserves a server generated custom field identifier', function () {
    $field = SpaceField::factory()->create();

    expect($field->field_key)->toStartWith('custom_')
        ->and($field->field_key)->not->toBeIn(config('testimonials.reserved_field_keys'));
});

/*
|--------------------------------------------------------------------------
| Background colour
|--------------------------------------------------------------------------
|
| The embed's background colour is written straight into a style attribute,
| so only a hexadecimal colour in the `#RRGGBB` form is accepted.
|
*/

it('accepts a valid hexadecimal colour', function (string $colour) {
    $validator = Validator::make(
        ['background_color' => $colour],
        ['background_color' => [new HexColor]],
    );

    expect($validator->fails())->toBeFalse();
})->with([
    '#ffffff',
    '#000000',
    '#2563eb',
    '#0F172A',
]);

it('rejects a colour that is not in the hexadecimal form', function (mixed $colour) {
    $validator = Validator::make(
        ['background_color' => $colour],
        ['background_color' => [new HexColor]],
    );

    expect($validator->fails())->toBeTrue();
})->with([
    'ffffff',
    '#fff',
    '#ffffffff',
    'rgb(255,255,255)',
    'white',
    'red',
    '#gggggg',
    '#12345',
    '#1234567',
    'url(javascript:alert(1))',
]);

it('rejects an empty background colour when the value is required', function () {
    $validator = Validator::make(
        ['background_color' => ''],
        ['background_color' => ['required', new HexColor]],
    );

    expect($validator->fails())->toBeTrue();
});

it('rejects a non string background colour', function () {
    $validator = Validator::make(
        ['background_color' => 123],
        ['background_color' => [new HexColor]],
    );

    expect($validator->fails())->toBeTrue();
});
