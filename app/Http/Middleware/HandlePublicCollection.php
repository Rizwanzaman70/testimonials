<?php

namespace App\Http\Middleware;

use App\Enums\SpaceStatus;
use App\Models\Space;
use App\Models\Testimonial;
use App\Services\CollectionSubmissionTokens;
use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class HandlePublicCollection
{
    public function handle(Request $request, Closure $next): Response
    {
        $space = Space::query()
            ->where('slug', $request->route('slug'))
            ->where('status', SpaceStatus::Active)
            ->firstOrFail();

        $request->attributes->set('collection.space', $space);

        if ($request->isMethod('GET')) {
            Inertia::pullFlashed($request);
            $response = $next($request);
            $response->headers->set('Cache-Control', 'private, no-store');

            return $response;
        }

        $input = $request->isJson() ? $request->json()->all() : $request->request->all();
        $token = $input['token'] ?? null;

        if (is_string($token) && preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            $key = CollectionSubmissionTokens::key($token);
            $entry = Cache::get($key);

            if ($this->isCurrent($entry, $space)) {
                try {
                    return Cache::lock($key.':processing', 120)->block(5, function () use ($request, $next, $key, $space): Response {
                        $entry = Cache::get($key);

                        if ($this->isCurrent($entry, $space) && $entry['accepted'] && $this->honeypotIsEmpty($request)) {
                            return self::confirmation($request, $space);
                        }

                        $this->throttle($request);
                        $this->checkSubmission($request, $this->isCurrent($entry, $space) ? $entry['version'] : null);

                        $response = $next($request);

                        if ($response->getStatusCode() === 303) {
                            $entry['accepted'] = true;
                            Cache::put($key, $entry, now()->setTimestamp($entry['expires_at']));
                        }

                        return $response;
                    });
                } catch (LockTimeoutException) {
                    throw ValidationException::withMessages(['submission' => 'Your submission is still processing. Please retry in a moment.']);
                }
            }
        }

        $this->throttle($request);
        $this->checkSubmission($request, null);
        abort(422);
    }

    public static function confirmation(Request $request, Space $space): Response
    {
        $request->session()->flash('collection.confirmed', $space->id);

        return to_route('collection.show', ['slug' => $space->slug], 303);
    }

    /**
     * @phpstan-assert-if-true array{space_id: int, version: string, issued_at: int, expires_at: int, accepted: bool} $entry
     */
    private function isCurrent(mixed $entry, Space $space): bool
    {
        return is_array($entry) && $entry['space_id'] === $space->id && $entry['expires_at'] > now()->timestamp;
    }

    private function checkSubmission(Request $request, ?string $version): void
    {
        if (! $this->honeypotIsEmpty($request)) {
            throw ValidationException::withMessages(['submission' => 'This submission could not be accepted.']);
        }

        if ($version === null || ! is_string(config("testimonials.disclosure.versions.{$version}"))) {
            throw ValidationException::withMessages(['token' => 'This form has expired or is invalid. Reload the page and try again.']);
        }

        $request->attributes->set('collection.disclosure_version', $version);
    }

    private function honeypotIsEmpty(Request $request): bool
    {
        return in_array($request->all()['company_website'] ?? null, [null, ''], true);
    }

    private function throttle(Request $request): void
    {
        $ip = $request->ip() ?? '';
        $key = 'collection:ip:'.hash_hmac('sha256', $ip, config('app.key'));
        $email = $request->input('email');
        $limits = [$key => config('testimonials.rate_limits.per_ip_per_hour')];

        if (is_string($email) && strlen($email) <= 1020 && trim($email) !== '') {
            $emailKey = hash_hmac('sha256', $ip."\0".Testimonial::normalizeEmail($email), config('app.key'));
            $limits['collection:ip-email:'.$emailKey] = config('testimonials.rate_limits.per_ip_email_per_hour');
        }

        Cache::lock($key.':rate', 10)->block(5, function () use ($limits): void {
            $retryAfter = 0;

            foreach ($limits as $key => $limit) {
                if (RateLimiter::tooManyAttempts($key, $limit)) {
                    $retryAfter = max($retryAfter, RateLimiter::availableIn($key));
                }
            }

            if ($retryAfter > 0) {
                abort(response()->json([
                    'message' => 'Too many submissions. Please wait before trying again.',
                    'retry_after' => $retryAfter,
                ], 429, ['Retry-After' => (string) $retryAfter]));
            }

            foreach (array_keys($limits) as $key) {
                RateLimiter::hit($key, 3600);
            }
        });
    }
}
