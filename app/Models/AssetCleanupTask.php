<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $path
 * @property int $attempts
 * @property Carbon $next_attempt_at
 * @property Carbon|null $completed_at
 * @property string|null $last_error
 */
#[Fillable(['path', 'attempts', 'next_attempt_at', 'completed_at', 'last_error'])]
class AssetCleanupTask extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'next_attempt_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }
}
