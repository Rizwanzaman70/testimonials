<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Services\StripeWebhookProcessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use UnexpectedValueException;

class StripeWebhookController extends Controller
{
    public function __invoke(Request $request, StripeWebhookProcessor $processor): JsonResponse
    {
        $secret = config('cashier.webhook.secret');
        if (! is_string($secret) || ! str_starts_with($secret, 'whsec_')) {
            return response()->json(['message' => 'Webhook is not configured.'], 503);
        }

        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                (string) $request->header('Stripe-Signature'),
                $secret,
                (int) config('cashier.webhook.tolerance', 300),
            );
        } catch (SignatureVerificationException|UnexpectedValueException) {
            return response()->json(['message' => 'Invalid webhook.'], 400);
        }

        $payload = $event->toArray();
        $id = $payload['id'] ?? null;
        $type = $payload['type'] ?? null;
        $object = data_get($payload, 'data.object');
        if (($payload['livemode'] ?? null) !== false || ! is_string($id) || ! is_string($type) || ! is_array($object)
            || preg_match('/\Aevt_[a-zA-Z0-9_]{1,240}\z/', $id) !== 1
            || preg_match('/\A[a-z_][a-z0-9_.]{1,254}\z/', $type) !== 1) {
            return response()->json(['message' => 'Unsupported event.'], 400);
        }

        if (! $processor->receive($id, $type, $object)) {
            return response()->json(['message' => 'Event processing will be retried.'], 503);
        }

        return response()->json(['received' => true]);
    }
}
