<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;

/**
 * Central helper to write audit-trail entries ("who did what").
 */
class Activity
{
    public static function log(
        string $action,
        ?string $description = null,
        ?string $subjectType = null,
        ?int $subjectId = null,
        ?string $subjectLabel = null,
        ?array $changes = null,
        $user = null,
    ): ActivityLog {
        $user ??= Auth::user();
        $request = app()->runningInConsole() ? null : request();

        return ActivityLog::create([
            'user_id' => $user?->id,
            'user_name' => $user?->name ?? (app()->runningInConsole() ? 'Système (console)' : null),
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'subject_label' => $subjectLabel ? mb_substr($subjectLabel, 0, 250) : null,
            'description' => $description ? mb_substr($description, 0, 250) : null,
            'changes' => $changes ?: null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 250) : null,
        ]);
    }
}
