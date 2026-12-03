<?php

namespace App\Services;

use App\Enums\FieldType;
use App\Models\Space;
use App\Models\SpaceField;
use App\Models\Testimonial;
use App\Models\TestimonialValue;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicTestimonialPresenter
{
    /**
     * @param  list<int>  $fieldIds
     * @param  callable(TestimonialValue): string  $imageUrl
     * @return list<array<string, mixed>>
     */
    public function cards(Space $space, array $fieldIds, bool $showRating, callable $imageUrl, ?int $limit = null): array
    {
        $query = $space->testimonials()->publiclyVisible()
            ->with('testimonialValues.spaceField')
            ->orderByDesc('is_favourite')
            ->latest()
            ->orderByDesc('id');

        if ($limit !== null) {
            $query->limit($limit);
        }

        return array_values($query->get()->map(function (Testimonial $testimonial) use ($fieldIds, $showRating, $imageUrl): array {
            $answers = [];

            foreach ($testimonial->testimonialValues->sortBy(fn (TestimonialValue $answer) => $answer->spaceField?->display_order) as $answer) {
                $field = $answer->spaceField;
                if (! $field instanceof SpaceField || ! in_array($field->id, $fieldIds, true) || ! $field->isEligibleForPublicDisplay() || $answer->value === null) {
                    continue;
                }

                if ($field->field_type === FieldType::Email) {
                    continue;
                }

                $answers[] = [
                    'label' => $field->label,
                    'text' => $field->field_type === FieldType::Image ? null : $this->text($field, $answer->value),
                    'imageUrl' => $field->field_type === FieldType::Image ? $imageUrl($answer) : null,
                ];
            }

            return [
                'name' => $testimonial->name,
                'text' => $testimonial->text,
                'rating' => $showRating ? $testimonial->rating : null,
                'answers' => $answers,
            ];
        })->all());
    }

    /** @param list<int> $fieldIds */
    public function photo(Space $space, array $fieldIds, string $value): StreamedResponse
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($id === false, 404);

        $answer = $space->testimonialValues()
            ->whereIn('space_field_id', $fieldIds)
            ->whereHas('testimonial', fn ($query) => $query->publiclyVisible())
            ->with('spaceField')
            ->findOrFail($id);
        $field = $answer->spaceField;
        $path = $answer->value;

        abort_unless(
            $field instanceof SpaceField
                && $field->field_type === FieldType::Image
                && $field->isEligibleForPublicDisplay()
                && is_string($path)
                && preg_match('#\\Atestimonial-avatars/[a-f0-9-]{36}\\.png\\z#', $path)
                && Storage::disk('local')->exists($path),
            404,
        );

        return Storage::disk('local')->response($path, 'testimonial-photo.png', [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function text(SpaceField $field, string $value): string
    {
        if ($field->field_type !== FieldType::SocialProfile) {
            return $value;
        }

        $profiles = json_decode($value, true);
        if (! is_array($profiles)) {
            return '';
        }

        $lines = [];
        foreach ($profiles as $profile) {
            if (is_array($profile) && is_string($profile['label'] ?? null) && is_string($profile['url'] ?? null)) {
                $lines[] = $profile['label'].': '.$profile['url'];
            }
        }

        return implode("\n", $lines);
    }
}
