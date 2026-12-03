<?php

namespace App\Http\Controllers\Space;

use App\Enums\SpaceStatus;
use App\Exceptions\MissingFreePlanException;
use App\Http\Controllers\Controller;
use App\Models\Space;
use App\Models\Testimonial;
use App\Services\EntitlementResolver;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function overview(Request $request, EntitlementResolver $entitlements): Response
    {
        return $this->render($request, $entitlements, null);
    }

    public function show(Request $request, Space $space, EntitlementResolver $entitlements): Response
    {
        $this->authorize('view', $space);
        abort_unless($space->status === SpaceStatus::Active, 404);

        return $this->render($request, $entitlements, $space);
    }

    private function render(Request $request, EntitlementResolver $entitlements, ?Space $space): Response
    {
        $owner = $request->user();
        $timezone = in_array($owner->timezone, timezone_identifiers_list(), true) ? $owner->timezone : 'UTC';
        $today = CarbonImmutable::today($timezone);

        $request->validate([
            'range' => ['nullable', 'string', Rule::in(['7d', '30d', '90d', '12m', 'all', 'custom'])],
            'start' => ['required_if:range,custom', 'nullable', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:'.$today->toDateString()],
            'end' => ['required_if:range,custom', 'nullable', 'date_format:Y-m-d', 'after_or_equal:start', 'before_or_equal:'.$today->toDateString()],
        ]);

        $range = $request->string('range', '30d')->toString() ?: '30d';
        $account = Testimonial::query()->whereIn('space_id', Space::query()->where('user_id', $owner->id)->select('id'));
        $earliest = $range === 'all' ? (clone $account)->min('created_at') : null;
        $start = match ($range) {
            '7d' => $today->subDays(6),
            '90d' => $today->subDays(89),
            '12m' => $today->subMonthsNoOverflow(12)->addDay(),
            'all' => is_string($earliest) ? CarbonImmutable::parse($earliest, 'UTC')->setTimezone($timezone)->startOfDay() : $today,
            'custom' => CarbonImmutable::parse($request->string('start')->toString(), $timezone)->startOfDay(),
            default => $today->subDays(29),
        };
        $end = $range === 'custom'
            ? CarbonImmutable::parse($request->string('end')->toString(), $timezone)->startOfDay()
            : $today;
        $duration = $start->diffInDays($end);
        $granularity = $duration <= 90 ? 'daily' : ($duration <= 366 ? 'weekly' : 'monthly');
        $bucket = fn (CarbonImmutable $date): CarbonImmutable => match ($granularity) {
            'weekly' => $date->startOfWeek(),
            'monthly' => $date->startOfMonth(),
            default => $date->startOfDay(),
        };

        $counts = [];
        for ($day = $bucket($start); $day <= $end; $day = match ($granularity) {
            'weekly' => $day->addWeek(),
            'monthly' => $day->addMonthNoOverflow(),
            default => $day->addDay(),
        }) {
            $counts[$day->toDateString()] = 0;
        }

        $filtered = (clone $account)
            ->where('created_at', '>=', $start->utc())
            ->where('created_at', '<', $end->addDay()->utc());

        foreach ((clone $filtered)->select(['id', 'created_at'])->lazyById() as $testimonial) {
            if ($testimonial->created_at !== null) {
                $key = $bucket(CarbonImmutable::instance($testimonial->created_at)->setTimezone($timezone))->toDateString();
                $counts[$key] = ($counts[$key] ?? 0) + 1;
            }
        }

        $plan = null;
        try {
            $plan = $entitlements->resolve($owner);
        } catch (MissingFreePlanException) {
            // A missing plan catalogue must not grant any paid capacity.
        }

        return Inertia::render('spaces/dashboard', [
            'space' => $space === null ? null : ['id' => $space->id, 'title' => $space->title],
            'analytics' => [
                'url' => $space === null ? route('analytics.overview') : route('spaces.dashboard', $space),
                'range' => $range,
                'start' => $start->toDateString(),
                'end' => $end->toDateString(),
                'timezone' => $timezone,
                'granularity' => $granularity,
                'total' => (clone $filtered)->count(),
                'unique' => (clone $filtered)->distinct()->count('email_normalized'),
                'activeSpaces' => $owner->activeSpaces()->reorder()->count(),
                'heldSpaces' => $owner->spaces()->count(),
                'spaceTestimonials' => $space?->testimonials()->count(),
                'plan' => $plan === null ? null : [
                    'name' => $plan->name,
                    'free' => $plan->slug === EntitlementResolver::FREE_PLAN_SLUG,
                    'maxSpaces' => $plan->max_spaces,
                    'maxTestimonialsPerSpace' => $plan->max_testimonials_per_space,
                ],
                'billingUrl' => Route::has('billing.index') ? route('billing.index') : null,
                'series' => array_map(fn (string $date, int $count): array => [
                    'date' => $date,
                    'count' => $count,
                ], array_keys($counts), array_values($counts)),
            ],
        ]);
    }
}
