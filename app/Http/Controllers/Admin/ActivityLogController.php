<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityAction;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AdminActivityLog;
use App\Services\DayRange;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The activity log. There is only this page: entries cannot be changed or deleted. */
class ActivityLogController extends Controller
{
    public function __invoke(Request $request): View
    {
        $seesAll = $request->user()->can('view-all-logs');
        $filters = $this->filters($request, $seesAll);

        $logs = AdminActivityLog::with('admin')->visibleTo($request->user())
            ->when($filters['action'], fn ($query, $action) => $query->where('action', $action))
            ->when($filters['admin'], fn ($query, $id) => $query->where('admin_id', $id))
            ->tap(fn ($query) => DayRange::apply($query, 'created_at', $filters['from'], $filters['to']))
            ->latest('id')->paginate(20)->appends(array_filter($filters));

        return view('admin.logs.index', [
            'logs' => $logs,
            'filters' => $filters,
            'seesAll' => $seesAll,
            'admins' => $seesAll ? Admin::orderBy('name')->get() : collect(),
        ]);
    }

    /** Filter values from the address. Anything unusable is ignored. */
    private function filters(Request $request, bool $seesAll): array
    {
        $text = fn (string $key) => is_string($request->query($key)) ? $request->query($key) : '';

        return [
            'action' => ActivityAction::tryFrom($text('action'))?->value ?? '',
            'admin' => $seesAll && ctype_digit($text('admin')) ? $text('admin') : '',
            'from' => DayRange::day($request, 'from'),
            'to' => DayRange::day($request, 'to'),
        ];
    }
}
