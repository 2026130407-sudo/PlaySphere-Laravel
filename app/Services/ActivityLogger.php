<?php

namespace App\Services;

use App\Enums\ActivityAction;
use App\Models\Admin;
use App\Models\AdminActivityLog;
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
            'subject_id' => is_string($subject) ? null : $subject->getKey(),
            'description' => Str::limit($description, 250),
        ]);
    }
}
