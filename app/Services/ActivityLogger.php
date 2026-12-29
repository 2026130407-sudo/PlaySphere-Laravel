<?php

namespace App\Services;

use App\Enums\ActivityAction;
use App\Models\Admin;
use App\Models\AdminActivityLog;
use App\Models\Game;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Writes the activity log. Never pass passwords or other secrets in the description. */
class ActivityLogger
{
    public function log(?Admin $admin, ActivityAction $action, Model|string $subject, string $description): void
    {
        AdminActivityLog::create([
            'admin_id' => $admin?->id,
            'action' => $action->value,
            'subject_type' => is_string($subject) ? $subject : Str::snake(class_basename($subject)),
            // a game is known by its code, everything else by its number
            'subject_id' => $subject instanceof Model && ! $subject instanceof Game ? $subject->getKey() : null,
            'subject_code' => $subject instanceof Game ? $subject->code : null,
            'description' => Str::limit($description, 250),
        ]);
    }
}
