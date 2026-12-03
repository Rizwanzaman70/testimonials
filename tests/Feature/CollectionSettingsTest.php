<?php

use App\Actions\Space\AcceptTestimonialAction;
use App\Actions\Space\InitialisePredefinedFieldsAction;
use App\Enums\FieldLifecycle;
use App\Enums\FieldType;
use App\Models\Space;
use App\Models\SpaceField;
use App\Models\Testimonial;
use App\Models\TestimonialValue;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->space = Space::factory()->create(['theme' => 'minimal', 'rating_enabled' => false]);
    $this->settingsUrl = route('spaces.collection-settings.edit', $this->space);
});

function fieldSettings(?SpaceField $field = null, array $changes = []): array
{
    return [
        ...($field ? ['id' => $field->id] : []),
        'label' => $field?->label ?? 'Job title',
        'type' => $field?->field_type->value ?? 'short_text',
        'mode' => $field?->mode->value ?? 'optional',
        'is_public_displayable' => $field?->is_public_displayable ?? false,
        ...$changes,
    ];
}

it('authorizes settings and rejects foreign fields atomically', function () {
    $foreign = SpaceField::factory()->create();

    $this->get($this->settingsUrl)->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get($this->settingsUrl)->assertForbidden();
    $this->patchJson($this->settingsUrl, [])->assertForbidden();

    $this->actingAs($this->space->user)->patchJson($this->settingsUrl, [
        'theme' => 'bold',
        'rating_enabled' => true,
        'fields' => [fieldSettings(), fieldSettings($foreign)],
    ])->assertUnprocessable()->assertJsonValidationErrors('fields.1.id');

    expect($this->space->spaceFields()->exists())->toBeFalse()
        ->and($this->space->fresh()->theme)->toBe('minimal')
        ->and($this->space->fresh()->rating_enabled)->toBeFalse();
});

it('updates predefined settings and creates private custom fields in form order', function () {
    app(InitialisePredefinedFieldsAction::class)->execute($this->space);
    $predefined = $this->space->spaceFields()->get();
    $company = $predefined->firstWhere('field_key', 'company');
    $this->actingAs($this->space->user)->get($this->settingsUrl)
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('spaces/collection-settings')
            ->has('fields', 6)
            ->where('theme', 'minimal'));

    $this->patch($this->settingsUrl, [
        'theme' => 'classic',
        'rating_enabled' => true,
        'fields' => [
            fieldSettings(changes: ['label' => 'Portfolio', 'type' => 'url', 'mode' => 'required', 'is_public_displayable' => true]),
            fieldSettings($company, ['label' => 'Organization', 'mode' => 'optional', 'is_public_displayable' => false]),
            fieldSettings(changes: ['label' => 'Background', 'type' => 'long_text', 'mode' => 'off']),
            fieldSettings(),
        ],
    ])->assertSessionHasNoErrors()->assertRedirect($this->settingsUrl);

    $portfolio = $this->space->spaceFields()->where('label', 'Portfolio')->firstOrFail();
    expect($portfolio->field_key)->toStartWith('custom_')
        ->and($portfolio->is_public_displayable)->toBeFalse()
        ->and($company->fresh()->field_key)->toBe('company')
        ->and($this->space->spaceFields()->where('is_predefined', true)->count())->toBe(6);

    $this->seed(PlanSeeder::class);
    $publicUrl = route('collection.show', $this->space->slug);
    $this->app['auth']->forgetGuards();
    $page = $this->get($publicUrl)->assertInertia(fn (AssertableInertia $page) => $page
        ->where('ratingEnabled', true)
        ->where('theme', config('testimonials.themes.classic.tokens'))
        ->where('fields.0.key', $portfolio->field_key)
        ->where('fields.0.required', true)
        ->where('fields.1.key', 'company')
        ->where('fields.1.label', 'Organization')
        ->where('fields.1.required', false)
        ->has('fields', 3));

    $submission = [
        'token' => $page->viewData('page')['props']['token'],
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'text' => 'Excellent work.',
        'rating' => 5,
    ];
    $this->from($publicUrl)->post($publicUrl, $submission)
        ->assertSessionHasErrors('answers.'.$portfolio->field_key, null, 'collection');
    $this->from($publicUrl)->post($publicUrl, [...$submission, 'answers' => [$portfolio->field_key => 'https://example.com']])
        ->assertRedirect();
    $testimonial = $this->space->testimonials()->sole();
    expect($testimonial->rating)->toBe(5)
        ->and($testimonial->testimonialValues()->sole()->space_field_id)->toBe($portfolio->id);
});

it('protects historical values through edits and retirement', function () {
    $field = SpaceField::factory()->for($this->space)->required()->create(['is_public_displayable' => true]);
    $testimonial = Testimonial::factory()->for($this->space)->create();
    $answer = TestimonialValue::factory()->for($testimonial)->for($field)->create(['value' => 'Engineer']);
    $key = $field->field_key;
    $payload = ['theme' => 'minimal', 'rating_enabled' => false];

    $this->actingAs($this->space->user)->patchJson($this->settingsUrl, [
        ...$payload, 'fields' => [fieldSettings($field, ['type' => 'url'])],
    ])->assertUnprocessable()->assertJsonValidationErrors('fields.0.type');

    $this->patch($this->settingsUrl, [
        ...$payload, 'fields' => [fieldSettings($field, ['type' => 'long_text', 'label' => 'Role description', 'mode' => 'off'])],
    ])->assertSessionHasNoErrors();
    expect($field->refresh()->field_type)->toBe(FieldType::LongText)
        ->and($field->field_key)->toBe($key)
        ->and($field->isEligibleForPublicDisplay())->toBeFalse();

    $this->patch($this->settingsUrl, [
        ...$payload, 'fields' => [fieldSettings($field, ['retire' => true])],
    ])->assertSessionHasNoErrors();

    expect($field->refresh()->lifecycle)->toBe(FieldLifecycle::Retired)
        ->and($field->isEligibleForPublicDisplay())->toBeFalse()
        ->and($answer->fresh()->value)->toBe('Engineer')
        ->and($this->space->collectionFields()->exists())->toBeFalse();

    config(['testimonials.fields.max_custom_fields_per_space' => 1]);
    $this->patchJson($this->settingsUrl, [
        ...$payload, 'fields' => [fieldSettings()],
    ])->assertUnprocessable()->assertJsonValidationErrors('fields');
});

it('rejects a submission validated before settings changed and cleans up its upload', function () {
    Storage::fake('local');
    $avatar = SpaceField::factory()->for($this->space)->predefined('avatar', FieldType::Image)->optional()->create();
    $validatedFields = $this->space->collectionFields()->get();

    $this->actingAs($this->space->user)->patch($this->settingsUrl, [
        'theme' => 'minimal',
        'rating_enabled' => true,
        'fields' => [fieldSettings($avatar, ['mode' => 'off'])],
    ])->assertSessionHasNoErrors();

    expect(fn () => app(AcceptTestimonialAction::class)->execute($this->space, $validatedFields, [
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'text' => 'Excellent work.',
        'answers' => ['avatar' => UploadedFile::fake()->image('avatar.png')],
    ], config('testimonials.disclosure.current_version')))
        ->toThrow(ValidationException::class, 'This form has changed.');

    expect($this->space->testimonials()->exists())->toBeFalse()
        ->and(Storage::disk('local')->allFiles())->toBeEmpty();
});
