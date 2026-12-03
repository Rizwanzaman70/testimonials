<?php

namespace App\Services;

use App\Exceptions\MissingFreePlanException;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Resolves the effective plan of an account from its stored subscription rows.
 *
 * Paid access is derived, never cached: there is no `users.is_paid` flag and
 * no request-supplied value can influence the outcome. The resolver reads the
 * local `subscriptions` and `plans` tables only and never contacts a payment
 * service — the billing capability owns that, and owns the webhooks that keep
 * these rows true.
 *
 * A subscription qualifies when it names a plan, carries a status of `active`
 * or `trialing`, and either has no end date or has an end date still to come.
 * A cancelled subscription keeps access while its paid period runs, because
 * it stays `active` with a future end date; once that date passes the
 * entitlement lapses.
 *
 * When more than one subscription qualifies, the resolution is conservative:
 * the plan with the **smallest** space limit is the one that applies. A
 * subscription's entitlement is never combined with another's — the limits of
 * the resolved plan are the limits that are enforced, and they are never the
 * sum of the limits of the qualifying subscriptions.
 */
class EntitlementResolver
{
    /**
     * The subscription statuses that carry a paid entitlement.
     *
     * @var list<string>
     */
    public const QUALIFYING_STATUSES = ['active', 'trialing'];

    /**
     * The slug of the plan every account falls back to.
     */
    public const FREE_PLAN_SLUG = 'free';

    /**
     * Resolve the effective plan of the given account.
     *
     * @throws MissingFreePlanException when the catalogue holds no Free plan
     */
    public function resolve(User $user): Plan
    {
        $plan = $this->resolveQualifyingPlan($user);

        return $plan ?? $this->freePlan();
    }

    /**
     * Resolve the plan of the account's qualifying subscriptions.
     *
     * Where several subscriptions qualify, the **most restrictive** of them
     * applies. This is deliberately the conservative direction.
     *
     * A quota that is enforced too tightly produces a refusal the owner can
     * resolve by upgrading; a quota that is enforced too loosely grants
     * capacity that was never paid for. The two mistakes are not symmetric, so
     * the resolution fails towards the restrictive one.
     *
     * Taking the smallest limit also means an ambiguous record — a duplicate
     * subscription, a stale row left behind by a failed webhook, a second
     * subscription that the billing layer has not yet reconciled — can never
     * *increase* what an account holds. It can only ever reduce it, which is
     * the safe direction for a limit that guards a paid tier.
     *
     * The choice is deterministic. Where two qualifying plans carry the same
     * space limit, the one with the smaller per-space testimonial limit is
     * taken, because that is the more restrictive of the two. Where both
     * limits are equal, the plan with the lower identifier is taken, so that
     * the same set of rows always resolves to the same plan.
     */
    private function resolveQualifyingPlan(User $user): ?Plan
    {
        $subscriptions = Subscription::query()
            ->where('user_id', $user->getKey())
            ->whereNotNull('plan_id')
            ->whereIn('stripe_status', self::QUALIFYING_STATUSES)
            ->where(function (Builder $query): void {
                $query->whereNull('ends_at')->orWhere('ends_at', '>', now());
            })
            ->with('plan')
            ->get();

        $plans = $subscriptions
            ->map(fn (Subscription $subscription): ?Plan => $subscription->plan)
            ->filter()
            ->values();

        if ($plans->isEmpty()) {
            return null;
        }

        return $plans->sort($this->mostRestrictiveFirst())->first();
    }

    /**
     * The comparator that orders qualifying plans from most to least restrictive.
     *
     * The ordering is total: the space limit decides first, then the per-space
     * testimonial limit, then the plan's identifier. No two distinct plans can
     * compare equal, so the order does not depend on the order the rows were
     * read in.
     *
     * @return callable(Plan, Plan): int
     */
    private function mostRestrictiveFirst(): callable
    {
        return function (Plan $a, Plan $b): int {
            return $a->max_spaces <=> $b->max_spaces
                ?: $a->max_testimonials_per_space <=> $b->max_testimonials_per_space
                ?: $a->getKey() <=> $b->getKey();
        };
    }

    /**
     * The Free plan, which every account without a paid entitlement falls back to.
     *
     * @throws MissingFreePlanException when the catalogue holds no Free plan
     */
    private function freePlan(): Plan
    {
        $plan = Plan::query()->where('slug', self::FREE_PLAN_SLUG)->first();

        if ($plan === null) {
            throw MissingFreePlanException::make();
        }

        return $plan;
    }
}
