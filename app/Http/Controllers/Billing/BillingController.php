<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\PlanStripePrice;
use App\Models\Space;
use App\Models\Subscription;
use App\Services\EntitlementResolver;
use App\Services\StripeBillingGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Throwable;

class BillingController extends Controller
{
    public function index(Request $request, EntitlementResolver $entitlements, StripeBillingGateway $gateway): Response
    {
        $owner = $request->user();
        $plan = $entitlements->resolve($owner);
        $subscription = Subscription::query()->where('user_id', $owner->id)->latest('id')->first();
        $checkout = $request->query('checkout');

        return Inertia::render('billing/index', [
            'currentPlan' => $plan->slug,
            'plans' => Plan::query()->where('is_active', true)->orderBy('price_amount')->get()->map(fn (Plan $row): array => [
                'slug' => $row->slug,
                'name' => $row->name,
                'priceAmount' => $row->price_amount,
                'currency' => $row->currency,
                'interval' => $row->billing_interval->value,
                'maxSpaces' => $row->max_spaces,
                'maxTestimonials' => $row->max_testimonials_per_space,
            ]),
            'subscription' => $subscription === null ? null : [
                'status' => $subscription->stripe_status,
                'periodEnd' => $subscription->current_period_end?->toISOString(),
                'endsAt' => $subscription->ends_at?->toISOString(),
            ],
            'usage' => [
                'spaces' => $owner->spaces()->count(),
                'maxSpaces' => $plan->max_spaces,
                'maxTestimonials' => $plan->max_testimonials_per_space,
                'perSpace' => $owner->spaces()->withCount('testimonials')->orderBy('title')->get()->map(fn (Space $space): array => [
                    'id' => $space->id, 'title' => $space->title, 'count' => (int) $space->getAttribute('testimonials_count'),
                ]),
            ],
            'checkoutEnabled' => $gateway->configured() && $this->proPlan() !== null,
            'portalEnabled' => $gateway->configured() && (bool) $owner->getAttribute('stripe_id'),
            'checkoutResult' => in_array($checkout, ['returned', 'cancelled'], true) ? $checkout : null,
        ]);
    }

    public function checkout(Request $request, StripeBillingGateway $gateway, EntitlementResolver $entitlements): HttpResponse|RedirectResponse
    {
        $owner = $request->user();
        $plan = $this->proPlan();
        if (! $gateway->configured() || $plan === null) {
            throw ValidationException::withMessages(['billing' => 'Stripe test Checkout is not configured.']);
        }
        if ($entitlements->resolve($owner)->slug !== EntitlementResolver::FREE_PLAN_SLUG) {
            throw ValidationException::withMessages(['billing' => 'You already have paid access. Manage your subscription instead.']);
        }

        try {
            return Inertia::location($gateway->checkout($owner, $plan));
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::channel('stripe')->warning('Checkout unavailable.', ['error' => $exception::class]);

            return back()->withErrors(['billing' => 'Checkout is unavailable. Please try again or contact support.']);
        }
    }

    public function portal(Request $request, StripeBillingGateway $gateway): HttpResponse|RedirectResponse
    {
        if (! $gateway->configured()) {
            throw ValidationException::withMessages(['billing' => 'Stripe test billing is not configured.']);
        }

        try {
            return Inertia::location($gateway->portal($request->user()));
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::channel('stripe')->warning('Customer portal unavailable.', ['error' => $exception::class]);

            return back()->withErrors(['billing' => 'The customer portal is unavailable. Please try again or contact support.']);
        }
    }

    private function proPlan(): ?Plan
    {
        $priceId = config('testimonials.stripe.pro_price_id');
        if (! is_string($priceId) || $priceId === '') {
            return null;
        }

        $plan = Plan::query()->where('slug', 'pro')->where('is_active', true)->first();
        $mapping = PlanStripePrice::query()->where('stripe_price_id', $priceId)->where('is_active', true)->first();
        if ($plan === null || $mapping === null || $mapping->plan_id !== $plan->id
            || $mapping->price_amount !== $plan->price_amount || $mapping->currency !== $plan->currency) {
            return null;
        }

        return $plan;
    }
}
