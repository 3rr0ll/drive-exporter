<?php

namespace App\Services\Logging;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class AuditLogger
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function record(string $event, Model $subject, array $context): void
    {
        Log::info($event, [
            'subject_id' => $subject->getKey(),
            'actor_id' => Auth::id(),
            ...$context,
        ]);
    }
}
