<?php

use App\Enums\FieldType;
use App\Enums\SpaceStatus;
use App\Models\AssetCleanupTask;
use App\Models\Embed;
use App\Models\Plan;
use App\Models\Space;
use App\Models\SpaceField;
use App\Models\Testimonial;
use App\Models\TestimonialValue;
use App\Services\RetentionService;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Plan::factory()->free()->create();
});

test('owners can archive and unarchive a Space without changing its identity or deleting data', function () {
    $space = Space::factory()->create();
    $testimonial = Testimonial::factory()->for($space)->published()->create();
    $embed = Embed::factory()->for($space)->create();
    $url = route('spaces.lifecycle', $space);
    $this->actingAs($space->user)->patch($url, ['operation' => 'archive'])->assertRedirect(route('spaces.index'));
    expect($space->fresh()->status)->toBe(SpaceStatus::Archived)
        ->and($testimonial->fresh())->not->toBeNull();
    $this->get(route('collection.show', $space->slug))->assertNotFound();
    $this->get(route('wall.show', $space->public_id))->assertNotFound();
    $this->get(route('widget.show', $embed->public_id))->assertNotFound();
    $this->get(route('spaces.index'))->assertInertia(fn (Assert $page) => $page
        ->where('archivedCount', 1)
        ->where('archived.0.id', $space->id));
    $this->patch($url, ['operation' => 'unarchive'])->assertRedirect();
    expect($space->fresh()->status)->toBe(SpaceStatus::Active);
    $this->get(route('wall.show', $space->public_id))->assertOk();
});

test('Space restoration resolves slug collisions and preserves individually deleted children', function () {
    $space = Space::factory()->create(['slug' => 'recover-me']);
    $active = Testimonial::factory()->for($space)->published()->create();
    $deleted = Testimonial::factory()->for($space)->softDeleted()->create();
    $id = $space->public_id;
    $url = route('spaces.lifecycle', $space);

    $this->actingAs($space->user)->patch($url, ['operation' => 'delete'])->assertRedirect();
    $this->assertSoftDeleted($space);
    expect($space->fresh()->slug)->toBeNull();
    Space::factory()->create(['slug' => 'recover-me']);

    $this->patch($url, ['operation' => 'restore'])->assertRedirect();
    expect($space->fresh()->slug)->toBe('recover-me-2')
        ->and($space->fresh()->public_id)->toBe($id)
        ->and($active->fresh()->trashed())->toBeFalse()
        ->and($deleted->fresh()->trashed())->toBeTrue();
});

test('restore enforces owner authorization, recovery deadline and current quota', function () {
    $space = Space::factory()->softDeleted()->create();
    $other = Space::factory()->create();
    $url = route('spaces.lifecycle', $space);
    $this->actingAs($other->user)->patch($url, ['operation' => 'restore'])->assertForbidden();

    Space::factory()->count(3)->for($space->user)->create();
    $this->actingAs($space->user)->patch($url, ['operation' => 'restore'])->assertSessionHasErrors('operation');
    $this->assertSoftDeleted($space);
    $space->forceFill(['deleted_at' => now()->subDays(31)])->saveQuietly();
    $this->patch($url, ['operation' => 'restore'])->assertSessionHasErrors('operation');
    $this->get(route('spaces.index'))->assertInertia(fn (Assert $page) => $page->has('deleted', 0));
});

test('permanent Space deletion requires confirmation with current counts and queues private asset cleanup', function () {
    Storage::fake('local');
    $space = Space::factory()->create();
    $testimonial = Testimonial::factory()->for($space)->published()->create();
    $field = SpaceField::factory()->for($space)->predefined('avatar', FieldType::Image)->optional()->create();
    $path = 'testimonial-avatars/46d187b7-3139-49a7-90ea-35cb76c4a672.png';
    Storage::disk('local')->put($path, 'private photo');
    TestimonialValue::factory()->for($testimonial)->for($field)->create(['value' => $path]);
    $space->delete();

    $url = route('spaces.lifecycle', $space);
    $impact = app(RetentionService::class)->spaceImpact($space);
    $this->actingAs($space->user)->patch($url, ['operation' => 'purge'])->assertSessionHasErrors('confirmed');
    $this->patch($url, ['operation' => 'purge', 'confirmed' => true, 'impact' => [...$impact, 'assets' => 0]])->assertSessionHasErrors('operation');
    $this->patch($url, ['operation' => 'purge', 'confirmed' => true, 'impact' => $impact])->assertRedirect();
    $this->assertDatabaseMissing('spaces', ['id' => $space->id]);
    $this->assertDatabaseMissing('testimonials', ['id' => $testimonial->id]);
    $this->assertDatabaseHas('asset_cleanup_tasks', ['path' => $path, 'completed_at' => null]);
    Storage::disk('local')->assertExists($path);
    expect(app(RetentionService::class)->cleanupDue())->toBe(0);
    Storage::disk('local')->assertMissing($path);
    expect(AssetCleanupTask::query()->firstOrFail()->completed_at)->not->toBeNull();
    expect(app(RetentionService::class)->cleanupDue())->toBe(0);
});

test('individual testimonial purge removes historical answers only after explicit confirmation', function () {
    $space = Space::factory()->create();
    $testimonial = Testimonial::factory()->for($space)->create();
    $field = SpaceField::factory()->for($space)->predefined()->optional()->retired()->create();
    $answer = TestimonialValue::factory()->for($testimonial)->for($field)->create(['value' => 'Old company']);
    $testimonial->delete();
    $url = route('spaces.inbox.update', [$space, $testimonial]);
    $this->actingAs($space->user)->patch($url, ['operation' => 'purge'])->assertSessionHasErrors('confirmed');
    $this->patch($url, ['operation' => 'purge', 'confirmed' => true, 'impact' => app(RetentionService::class)->testimonialImpact($testimonial)])->assertRedirect();
    $this->assertDatabaseMissing('testimonials', ['id' => $testimonial->id]);
    $this->assertDatabaseMissing('testimonial_values', ['id' => $answer->id]);
    $this->assertDatabaseHas('space_fields', ['id' => $field->id]);
});

test('scheduled expiration purges only expired deleted records and retains recent recoverable data', function () {
    $old = Space::factory()->softDeleted()->create();
    $old->forceFill(['deleted_at' => now()->subDays(31)])->saveQuietly();
    $recent = Space::factory()->softDeleted()->create();
    $active = Space::factory()->create();
    $expiredTestimonial = Testimonial::factory()->for($active)->softDeleted()->create();
    $expiredTestimonial->forceFill(['deleted_at' => now()->subDays(31)])->saveQuietly();
    $recentTestimonial = Testimonial::factory()->for($active)->softDeleted()->create();

    $this->artisan('testimonials:purge-expired')->assertSuccessful();
    $this->assertDatabaseMissing('spaces', ['id' => $old->id]);
    $this->assertDatabaseMissing('testimonials', ['id' => $expiredTestimonial->id]);
    $this->assertSoftDeleted($recent);
    $this->assertSoftDeleted($recentTestimonial);
    $this->assertDatabaseHas('spaces', ['id' => $active->id]);
});

test('failed cleanup persists its retry state without deleting arbitrary files', function () {
    Storage::fake('local');
    Storage::disk('local')->put('unrelated.txt', 'keep');
    $task = AssetCleanupTask::query()->create(['path' => 'unrelated.txt', 'next_attempt_at' => now()]);
    expect(app(RetentionService::class)->cleanupDue())->toBe(1);
    expect($task->fresh()->attempts)->toBe(1)
        ->and($task->fresh()->completed_at)->toBeNull()
        ->and($task->fresh()->next_attempt_at->isFuture())->toBeTrue();
    Storage::disk('local')->assertExists('unrelated.txt');
    expect(app(RetentionService::class)->cleanupDue())->toBe(0);
});

test('storage failures retry after backoff and successfully finish without re-deleting records', function () {
    $path = 'testimonial-avatars/01234567-89ab-4def-8123-456789abcdef.png';
    $task = AssetCleanupTask::query()->create(['path' => $path, 'next_attempt_at' => now()]);
    $disk = Mockery::mock(FilesystemAdapter::class);
    Storage::shouldReceive('disk')->with('local')->andReturn($disk);
    $disk->shouldReceive('exists')->with($path)->twice()->andReturn(true);
    $disk->shouldReceive('delete')->with($path)->twice()->andReturn(false, true);

    $retention = app(RetentionService::class);
    expect($retention->cleanupDue())->toBe(1);
    expect($task->fresh()->completed_at)->toBeNull()
        ->and($task->fresh()->attempts)->toBe(1);
    $this->travel(3)->minutes();
    expect($retention->cleanupDue())->toBe(0);
    expect($task->fresh()->completed_at)->not->toBeNull();
});

test('restoring a deleted archived Space retains its archived state', function () {
    $space = Space::factory()->archived()->softDeleted()->create();
    $this->actingAs($space->user)->patch(route('spaces.lifecycle', $space), ['operation' => 'restore'])->assertRedirect();
    expect($space->fresh()->status)->toBe(SpaceStatus::Archived)
        ->and($space->fresh()->trashed())->toBeFalse();
    $this->get(route('wall.show', $space->public_id))->assertNotFound();
});
