<?php

namespace App\Actions\Space;

use App\Enums\SpaceStatus;
use App\Models\Space;
use App\Models\SpaceField;
use App\Services\EntitlementResolver;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class AcceptTestimonialAction
{
    public function __construct(private EntitlementResolver $entitlements) {}

    /**
     * @param  Collection<int, SpaceField>  $fields
     * @param  array{name: string, email: string, text: string, rating?: int|null, consent?: bool, answers?: array<string, mixed>}  $data
     */
    public function execute(Space $space, Collection $fields, array $data, string $version): void
    {
        $paths = [];

        try {
            $answers = [];

            foreach ($fields as $field) {
                $value = $data['answers'][$field->field_key] ?? null;

                if ($value instanceof UploadedFile) {
                    $path = 'testimonial-avatars/'.Str::uuid().'.png';
                    $paths[] = $path;
                    $this->storeAvatar($value, $path, $field);
                    $value = $path;
                }

                if ($value !== null && $value !== []) {
                    $answers[$field->id] = is_array($value) ? json_encode($value, JSON_THROW_ON_ERROR) : $value;
                }
            }

            DB::transaction(function () use ($space, $fields, $data, $version, $answers): void {
                $locked = Space::query()->lockForUpdate()->find($space->id);

                abort_unless($locked !== null && $locked->status === SpaceStatus::Active && $locked->slug === $space->slug, 404);

                $currentFields = $locked->collectionFields()->lockForUpdate()->get();

                if ($locked->rating_enabled !== $space->rating_enabled || $currentFields->toArray() !== $fields->toArray()) {
                    throw ValidationException::withMessages(['token' => 'This form has changed. Reload the page and try again.']);
                }

                $plan = $this->entitlements->resolve($locked->user);

                if ($locked->testimonials()->count() >= $plan->max_testimonials_per_space) {
                    throw ValidationException::withMessages(['submission' => 'This page cannot accept more testimonials right now.']);
                }

                $testimonial = $locked->testimonials()->make([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'text' => $data['text'],
                    'rating' => $data['rating'] ?? null,
                ]);

                if ($data['consent'] ?? false) {
                    $testimonial->forceFill([
                        'consented_at' => now(),
                        'consent_text_version' => $version,
                    ]);
                }

                if (! $testimonial->save()) {
                    throw new RuntimeException('The testimonial could not be saved.');
                }

                foreach ($answers as $fieldId => $value) {
                    $answer = $testimonial->testimonialValues()->make(['space_field_id' => $fieldId, 'value' => $value]);
                    $answer->setRelation('testimonial', $testimonial);

                    if (! $answer->save()) {
                        throw new RuntimeException('The testimonial answer could not be saved.');
                    }
                }
            });
        } catch (Throwable $exception) {
            if ($paths !== []) {
                Storage::disk('local')->delete($paths);
            }

            throw $exception;
        }
    }

    private function storeAvatar(UploadedFile $file, string $path, SpaceField $field): void
    {
        if (! extension_loaded('gd')) {
            throw new RuntimeException('GD is required to process testimonial photos.');
        }

        $contents = $file->get();
        $image = is_string($contents) ? @imagecreatefromstring($contents) : false;

        if ($image === false) {
            throw ValidationException::withMessages(['answers.'.$field->field_key => 'Choose a valid JPEG, PNG or WebP image.']);
        }

        imagealphablending($image, false);
        imagesavealpha($image, true);

        ob_start();

        try {
            $encoded = imagepng($image);
            $png = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        if (! $encoded || ! is_string($png) || $png === '' || ! Storage::disk('local')->put($path, $png, 'private')) {
            throw new RuntimeException('The testimonial photo could not be stored.');
        }
    }
}
