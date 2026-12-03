<?php

use App\Enums\FieldType;
use App\Models\Plan;
use App\Models\Space;
use App\Models\SpaceField;
use App\Models\Subscription;
use App\Models\Testimonial;
use App\Models\TestimonialValue;
use Database\Seeders\PlanSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

beforeEach(function () {
    $this->seed(PlanSeeder::class);
    config(['testimonials.rate_limits.per_ip_email_per_hour' => 10]);
    $this->space = Space::factory()->create(['rating_enabled' => false]);
    $this->url = route('collection.show', $this->space->slug);
});

function collectionPayload(TestCase $test, string $url): array
{
    return [
        'token' => $test->get($url)->assertOk()->viewData('page')['props']['token'],
        'name' => 'Ada Lovelace',
        'email' => 'Ada@example.com',
        'text' => 'A great experience.',
    ];
}

it('shows ordered public fields and omits private data even for the signed-in owner', function () {
    $first = SpaceField::factory()->for($this->space)->required()->create(['display_order' => 1]);
    $second = SpaceField::factory()->for($this->space)->optional()->create(['display_order' => 2]);
    SpaceField::factory()->for($this->space)->required()->retired()->create();
    SpaceField::factory()->for($this->space)->create();
    Testimonial::factory()->for($this->space)->create(['text' => 'Private testimonial']);
    $this->space->update(['theme' => 'bold', 'prompt' => 'How did we help?']);

    $this->actingAs($this->space->user)->get($this->url)
        ->assertDontSee('Private testimonial')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('collection/show')
            ->where('title', $this->space->title)
            ->where('prompt', 'How did we help?')
            ->where('theme.accent', config('testimonials.themes.bold.tokens.accent'))
            ->where('fields', [
                ['key' => $first->field_key, 'label' => $first->label, 'type' => 'short_text', 'required' => true],
                ['key' => $second->field_key, 'label' => $second->label, 'type' => 'short_text', 'required' => false],
            ])
            ->missing('auth')
            ->missing('switcherSpaces')
            ->etc());
});

it('returns 404 on both routes for unavailable spaces', function () {
    $archived = Space::factory()->archived()->create();
    $deleted = Space::factory()->create();
    $deletedSlug = $deleted->slug;
    $deleted->delete();

    foreach ([$archived->slug, $deletedSlug, 'does-not-exist'] as $slug) {
        $url = route('collection.show', $slug);
        $this->get($url)->assertNotFound();
        $this->post($url)->assertNotFound();
    }
});

it('accepts and confirms a guest submission privately and ignores replay and client provenance', function () {
    $payload = collectionPayload($this, $this->url);
    $version = config('testimonials.disclosure.current_version');
    config([
        'testimonials.disclosure.current_version' => 'next',
        'testimonials.disclosure.versions.next' => 'New wording',
    ]);

    $this->post($this->url, [
        ...$payload,
        'consent' => '1',
        'consent_text_version' => 'next',
        'space_id' => Space::factory()->create()->id,
        'is_wall_of_love' => true,
    ])->assertStatus(303)->assertRedirect($this->url);

    $this->get($this->url)->assertInertia(fn (AssertableInertia $page) => $page
        ->component('collection/show')
        ->where('confirmed', true)
        ->where('token', null)
        ->missing('testimonial')
        ->etc())->assertDontSee($payload['email']);

    $this->post($this->url, ['token' => $payload['token']])->assertStatus(303);
    $testimonial = Testimonial::sole();

    expect($testimonial->space_id)->toBe($this->space->id)
        ->and($testimonial->email_normalized)->toBe('ada@example.com')
        ->and($testimonial->consented_at)->not->toBeNull()
        ->and($testimonial->consent_text_version)->toBe($version)
        ->and($testimonial->is_wall_of_love)->toBeFalse();
});

it('rejects required, disallowed and incorrectly typed answers without flashing input and permits retry', function () {
    $this->space->update(['rating_enabled' => true]);
    $required = SpaceField::factory()->for($this->space)->required()->create();
    $disabled = SpaceField::factory()->for($this->space)->create();
    $retired = SpaceField::factory()->for($this->space)->optional()->retired()->create();
    $foreign = SpaceField::factory()->optional()->create();
    $payload = collectionPayload($this, $this->url);

    $this->post($this->url, ['token' => $payload['token']])
        ->assertRedirect($this->url)
        ->assertSessionHasErrorsIn('collection', ['name', 'email', 'text', 'rating', 'answers.'.$required->field_key])
        ->assertSessionMissing('_old_input');

    $this->post($this->url, [
        ...$payload,
        'email' => 'not-an-email',
        'rating' => '3.5',
        'answers' => [
            $required->field_key => ['invalid'],
            $disabled->field_key => 'disabled',
            $retired->field_key => 'retired',
            $foreign->field_key => 'foreign',
        ],
    ])->assertSessionHasErrorsIn('collection', ['email', 'rating', 'answers', 'answers.'.$required->field_key]);

    $this->post($this->url, [
        ...$payload,
        'rating' => '5',
        'answers' => [$required->field_key => 'Required answer'],
    ])->assertStatus(303);

    $testimonial = Testimonial::sole();

    expect($testimonial->rating)->toBe(5)
        ->and($testimonial->consented_at)->toBeNull()
        ->and($testimonial->consent_text_version)->toBeNull()
        ->and($testimonial->testimonialValues()->sole()->value)->toBe('Required answer');
});

it('rejects disabled ratings and validates nested labelled HTTP profiles', function () {
    $profile = SpaceField::factory()->for($this->space)->predefined('other_social', FieldType::SocialProfile)->optional()->create();
    $payload = collectionPayload($this, $this->url);
    $key = 'answers.'.$profile->field_key;

    $this->post($this->url, [
        ...$payload,
        'rating' => 1,
        'answers' => [$profile->field_key => [['url' => 'ftp://example.com', 'extra' => 'bad']]],
    ])->assertSessionHasErrorsIn('collection', ['rating', $key.'.0', $key.'.0.label', $key.'.0.url']);

    $profiles = [['label' => 'My profile', 'url' => 'https://example.com/ada']];
    $this->post($this->url, [...$payload, 'answers' => [$profile->field_key => $profiles]])->assertStatus(303);

    expect(Testimonial::sole()->rating)->toBeNull()
        ->and(json_decode(TestimonialValue::sole()->value, true))->toBe($profiles);
});

it('rejects missing malformed expired or foreign tokens and a filled honeypot', function () {
    $payload = collectionPayload($this, $this->url);
    $foreign = collectionPayload($this, route('collection.show', Space::factory()->create()->slug));

    $this->post($this->url, ['token' => null])->assertSessionHasErrorsIn('collection', 'token');
    $this->post($this->url, ['token' => []])->assertSessionHasErrorsIn('collection', 'token');
    $this->post($this->url, $foreign)->assertSessionHasErrorsIn('collection', 'token');
    $this->post($this->url, [...$payload, 'company_website' => 'filled'])->assertSessionHasErrorsIn('collection', 'submission');
    $this->travel(61)->minutes();
    $this->post($this->url, $payload)->assertSessionHasErrorsIn('collection', 'token');

    expect(Testimonial::query()->count())->toBe(0);
});

it('limits normalized email and IP independently with retry timing', function () {
    config([
        'testimonials.rate_limits.per_ip_per_hour' => 2,
        'testimonials.rate_limits.per_ip_email_per_hour' => 1,
    ]);

    $this->post($this->url, collectionPayload($this, $this->url))->assertStatus(303);
    $this->get($this->url);
    $payload = collectionPayload($this, $this->url);

    $this->post($this->url, [...$payload, 'email' => ' ada@EXAMPLE.COM '])
        ->assertStatus(429)
        ->assertHeader('Retry-After')
        ->assertJsonPath('message', 'Too many submissions. Please wait before trying again.');

    $this->post($this->url, [...$payload, 'email' => 'other@example.com'])->assertStatus(303);
    $this->get($this->url);

    $this->post($this->url, [...collectionPayload($this, $this->url), 'email' => 'third@example.com'])
        ->assertStatus(429)
        ->assertHeader('Retry-After');

    expect(Testimonial::query()->count())->toBe(2);
});

it('stores a re-encoded private photo and removes staged storage when capacity is unavailable', function () {
    Storage::fake('local');
    $field = SpaceField::factory()->for($this->space)->predefined('avatar', FieldType::Image)->optional()->create();
    $free = Plan::query()->where('slug', 'free')->sole();
    $free->update(['max_testimonials_per_space' => 1]);
    $existing = Testimonial::factory()->for($this->space)->create();
    $payload = collectionPayload($this, $this->url);
    $marker = 'private-metadata-marker';

    $file = function () use ($marker): UploadedFile {
        $png = UploadedFile::fake()->image('avatar.png', 32, 32)->get();
        $chunk = 'tEXt'.'Comment'."\0".$marker;
        $metadata = pack('N', strlen($chunk) - 4).$chunk.pack('N', crc32($chunk));

        return UploadedFile::fake()->createWithContent('avatar.png', substr($png, 0, -12).$metadata.substr($png, -12));
    };

    $this->post($this->url, [...$payload, 'answers' => [$field->field_key => $file()]])
        ->assertSessionHasErrorsIn('collection', 'submission');
    expect(Storage::disk('local')->allFiles())->toBe([]);

    $existing->delete();
    $this->post($this->url, [...$payload, 'answers' => [$field->field_key => $file()]])->assertStatus(303);

    $path = TestimonialValue::sole()->value;
    Storage::disk('local')->assertExists($path);
    Storage::disk('public')->assertMissing($path);
    $this->get('/storage/'.$path)->assertForbidden();
    expect(Storage::disk('local')->get($path))->not->toContain($marker);
});

it('validates avatar content and dimensions before accepting an upload', function () {
    Storage::fake('local');
    $field = SpaceField::factory()->for($this->space)->predefined('avatar', FieldType::Image)->required()->create();
    config(['testimonials.collection.avatar_max_dimension' => 32]);
    $payload = collectionPayload($this, $this->url);

    foreach ([
        UploadedFile::fake()->createWithContent('avatar.png', 'not an image'),
        UploadedFile::fake()->image('avatar.png', 33, 32),
    ] as $avatar) {
        $this->post($this->url, [...$payload, 'answers' => [$field->field_key => $avatar]])
            ->assertSessionHasErrorsIn('collection', 'answers.'.$field->field_key);
    }

    expect(Storage::disk('local')->allFiles())->toBe([])
        ->and(Testimonial::query()->count())->toBe(0);
});

it('rolls back a failed answer write and lets the same token retry', function () {
    Storage::fake('local');
    $field = SpaceField::factory()->for($this->space)->predefined('avatar', FieldType::Image)->optional()->create();
    $payload = collectionPayload($this, $this->url);
    $avatar = fn () => UploadedFile::fake()->image('avatar.png', 32, 32);
    $fail = true;

    TestimonialValue::creating(function () use (&$fail): void {
        if ($fail) {
            throw new RuntimeException('Simulated answer write failure.');
        }
    });

    $this->post($this->url, [...$payload, 'answers' => [$field->field_key => $avatar()]])
        ->assertSessionHasErrorsIn('collection', 'submission');
    expect(Testimonial::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);

    $fail = false;
    $this->post($this->url, [...$payload, 'answers' => [$field->field_key => $avatar()]])->assertStatus(303);
    expect(Testimonial::query()->count())->toBe(1);
});

it('uses the downgraded entitlement and counts hidden and unconsented records', function () {
    $free = Plan::query()->where('slug', 'free')->sole();
    $free->update(['max_testimonials_per_space' => 1]);
    $pro = Plan::query()->where('slug', 'pro')->sole();
    $subscription = Subscription::query()->forceCreate([
        'user_id' => $this->space->user_id,
        'plan_id' => $pro->id,
        'type' => 'default',
        'stripe_id' => 'sub_'.Str::random(10),
        'stripe_status' => 'active',
    ]);
    Testimonial::factory()->for($this->space)->count(2)->create(['is_hidden' => true, 'consented_at' => null, 'consent_text_version' => null]);
    $payload = collectionPayload($this, $this->url);
    $subscription->update(['stripe_status' => 'canceled']);

    $this->post($this->url, $payload)->assertSessionHasErrorsIn('collection', 'submission');

    expect($this->space->testimonials()->count())->toBe(2);
});
