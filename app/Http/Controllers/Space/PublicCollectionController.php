<?php

namespace App\Http\Controllers\Space;

use App\Actions\Space\AcceptTestimonialAction;
use App\Enums\FieldMode;
use App\Http\Controllers\Controller;
use App\Http\Middleware\HandlePublicCollection;
use App\Http\Requests\Space\StoreTestimonialRequest;
use App\Models\Space;
use App\Services\CollectionSubmissionTokens;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class PublicCollectionController extends Controller
{
    public function show(Request $request, CollectionSubmissionTokens $tokens): Response
    {
        /** @var Space $space */
        $space = $request->attributes->get('collection.space');
        $confirmed = $request->session()->get('collection.confirmed') === $space->id;
        $version = config('testimonials.disclosure.current_version');

        return Inertia::render('collection/show', [
            'title' => $space->title,
            'subtitle' => $space->subtitle,
            'prompt' => $space->prompt,
            'slug' => $space->slug,
            'theme' => config("testimonials.themes.{$space->theme}.tokens", config('testimonials.themes.minimal.tokens')),
            'ratingEnabled' => $space->rating_enabled,
            'fields' => $space->collectionFields()->get()->map(fn ($field) => [
                'key' => $field->field_key,
                'label' => $field->label,
                'type' => $field->field_type->value,
                'required' => $field->mode === FieldMode::Required,
            ]),
            'confirmed' => $confirmed,
            'token' => $confirmed ? null : $tokens->issue($space, $version),
            'disclosure' => config("testimonials.disclosure.versions.{$version}"),
            'maxSocialProfiles' => config('testimonials.collection.max_social_profiles'),
        ]);
    }

    public function store(StoreTestimonialRequest $request, AcceptTestimonialAction $accept): HttpResponse
    {
        /** @var Space $space */
        $space = $request->attributes->get('collection.space');

        try {
            $accept->execute(
                $space,
                $request->attributes->get('collection.fields'),
                [
                    'name' => $request->string('name')->toString(),
                    'email' => $request->string('email')->toString(),
                    'text' => $request->string('text')->toString(),
                    'rating' => $space->rating_enabled ? $request->integer('rating') : null,
                    'consent' => $request->boolean('consent'),
                    'answers' => $request->validated('answers', []),
                ],
                $request->attributes->get('collection.disclosure_version'),
            );
        } catch (ValidationException|HttpExceptionInterface $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::error('Testimonial acceptance failed.', ['exception_type' => $exception::class]);

            throw ValidationException::withMessages(['submission' => 'Your testimonial could not be saved. Please try again.']);
        }

        return HandlePublicCollection::confirmation($request, $space);
    }
}
