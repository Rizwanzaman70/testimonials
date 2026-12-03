<?php

namespace App\Services;

use App\Models\Space;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

class CollectionSubmissionTokens
{
    public function issue(Space $space, string $version): string
    {
        $token = bin2hex(random_bytes(32));
        $issuedAt = now();
        $expiresAt = $issuedAt->copy()->addMinutes(config('testimonials.rate_limits.submission_token_ttl_minutes'));

        if (! Cache::put(self::key($token), [
            'space_id' => $space->id,
            'version' => $version,
            'issued_at' => $issuedAt->timestamp,
            'expires_at' => $expiresAt->timestamp,
            'accepted' => false,
        ], $expiresAt)) {
            throw new RuntimeException('The collection form could not be initialized.');
        }

        return $token;
    }

    public static function key(string $token): string
    {
        return 'collection:token:'.hash('sha256', $token);
    }
}
