<?php

namespace App\Services;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\Memo;
use Illuminate\Support\Facades\Auth;

class ActivityLoggerService
{
    /**
     * @param  array<string, mixed>|null  $properties
     */
    public function log(
        ActivityAction $action,
        string $description,
        ?Memo $memo = null,
        ?array $properties = null,
        ?int $userId = null,
    ): ActivityLog {
        return ActivityLog::create([
            'user_id' => $userId ?? Auth::id(),
            'memo_id' => $memo?->id,
            'action' => $action,
            'description' => $description,
            'properties' => $properties,
            'ip_address' => request()?->ip(),
            'created_at' => now(),
        ]);
    }
}