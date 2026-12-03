<?php

namespace App\Actions\Space;

use App\Enums\SpaceStatus;
use App\Models\Space;
use App\Models\Testimonial;
use App\Services\EntitlementResolver;
use App\Services\RetentionService;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class ManageTestimonialAction
{
    public function __construct(private EntitlementResolver $entitlements, private RetentionService $retention) {}

    public static function recoveryCutoff(): CarbonInterface
    {
        return RetentionService::cutoff();
    }

    /** @param array<string, mixed> $data */
    public function execute(Space $space, int $testimonialId, array $data): void
    {
        DB::transaction(function () use ($space, $testimonialId, $data): void {
            $locked = Space::query()->where('user_id', $space->user_id)->lockForUpdate()->findOrFail($space->id);
            abort_unless($locked->status === SpaceStatus::Active, 404);

            $operation = $data['operation'];
            $query = $locked->testimonials();

            if (in_array($operation, ['restore', 'purge'], true)) {
                $query->onlyTrashed();
            } elseif ($operation === 'withdraw') {
                $query->withTrashed();
            }

            $testimonial = $query->lockForUpdate()->findOrFail($testimonialId);

            match ($operation) {
                'edit' => $testimonial->update([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'text' => $data['text'],
                ]),
                'favourite' => $testimonial->update(['is_favourite' => (bool) $data['enabled']]),
                'wall-of-love' => $this->selectForWall($testimonial, (bool) $data['enabled']),
                'hide' => $testimonial->update(['is_hidden' => (bool) $data['enabled']]),
                'withdraw' => $this->withdraw($testimonial),
                'delete' => $testimonial->delete(),
                'restore' => $this->restore($locked, $testimonial),
                'purge' => $this->retention->purgeTestimonial($testimonial, $data['impact']),
                default => throw new InvalidArgumentException('Unsupported testimonial operation.'),
            };
        });
    }

    private function selectForWall(Testimonial $testimonial, bool $selected): void
    {
        if ($selected && ! $testimonial->is_wall_of_love && ! $testimonial->canBePublished()) {
            throw ValidationException::withMessages(['operation' => 'Public consent is required to select this testimonial.']);
        }

        $testimonial->update(['is_wall_of_love' => $selected]);
    }

    private function withdraw(Testimonial $testimonial): void
    {
        if ($testimonial->consented_at === null) {
            throw ValidationException::withMessages(['operation' => 'This testimonial has no consent to withdraw.']);
        }

        if ($testimonial->consent_withdrawn_at === null) {
            $testimonial->withdrawConsent();
        }
    }

    private function restore(Space $space, Testimonial $testimonial): void
    {
        if ($testimonial->deleted_at?->lte(self::recoveryCutoff())) {
            throw ValidationException::withMessages(['operation' => 'The recovery period has ended for this testimonial.']);
        }

        $plan = $this->entitlements->resolve($space->user);
        if ($space->testimonials()->count() >= $plan->max_testimonials_per_space) {
            throw ValidationException::withMessages(['operation' => 'This space has reached its testimonial limit. Free up capacity before restoring.']);
        }

        $testimonial->restore();
    }
}
