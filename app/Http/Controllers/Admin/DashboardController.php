<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArticleStatus;
use App\Enums\SubmissionAction;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AdminActivityLog;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\ArticleSubmissionHistory;
use App\Models\Player;
use App\Models\Reward;
use App\Support\Clock;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * First page after login. Every figure is counted at that moment; articles in the bin are left out.
 * A Super Admin gets all articles, an Admin their own, a Moderator all but drafts (Article::countedFor).
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $admin = $request->user();
        $byStatus = Article::countedFor($admin)->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $statuses = ArticleStatus::casesFor($admin);
        $seesAll = $admin->can('view-submissions');
        $steps = fn () => ArticleSubmissionHistory::with(['article', 'admin'])
            ->whereHas('article', fn ($query) => $query->countedFor($admin))->latest('id')->limit(5);

        return view('admin.dashboard', [
            'role' => $admin->role->name,
            'seesAll' => $seesAll,
            'total' => $byStatus->sum(),
            'statuses' => array_map(fn (ArticleStatus $status) => [$status, $byStatus->get($status->value, 0)], $statuses),
            'statusNames' => $statuses,
            'categories' => ArticleCategory::withCount([
                'articles' => fn ($query) => $query->countedFor($admin),
                ...collect($statuses)->mapWithKeys(fn (ArticleStatus $status) => [
                    'articles as '.$status->value.'_count' => fn ($query) => $query->countedFor($admin)->where('status', $status),
                ]),
            ])->orderByDesc('articles_count')->orderBy('name')->get(),
            // only counted for those who may see accounts
            'accounts' => $admin->can('manage-admins')
                ? ['total' => Admin::count(), 'blocked' => Admin::where('is_active', false)->count()]
                : null,
            // numbers only, never who did what
            'players' => $admin->can('manage-admins') ? Player::where('is_active', true)->count() : null,
            'playerDays' => $admin->can('manage-admins') ? $this->playerDays() : null,
            'months' => $this->months($admin),
            // everyone's submissions and reviews, or for an author the changes to their own articles
            'submissions' => $seesAll ? $steps()->whereIn('action', SubmissionAction::SUBMISSIONS)->get() : null,
            'reviews' => $seesAll ? $steps()->whereIn('action', SubmissionAction::REVIEWS)->get() : null,
            'changes' => $seesAll ? null : $steps()->get(),
            // what the author has to correct first, then what is waiting
            'open' => $seesAll ? null : Article::countedFor($admin)->whereIn('status', [ArticleStatus::Returned, ArticleStatus::Pending])
                ->orderByRaw("status = 'returned' desc")->latest('updated_at')->limit(5)->get(),
            'logs' => AdminActivityLog::with('admin')->visibleTo($admin)->latest('id')->limit(6)->get(),
        ]);
    }

    /** Submissions in each of the last six months, months in Malaysian time. */
    private function months(Admin $admin): array
    {
        $zone = config('app.display_timezone');
        $first = Carbon::now($zone)->startOfMonth()->subMonths(5);
        $counts = ArticleSubmissionHistory::whereIn('action', SubmissionAction::SUBMISSIONS)->where('created_at', '>=', $first->copy()->utc())
            ->whereHas('article', fn ($query) => $query->countedFor($admin))->pluck('created_at')
            ->countBy(fn (Carbon $at) => $at->copy()->timezone($zone)->format('Y-m'));

        return collect(range(0, 5))->map(fn (int $i) => $first->copy()->addMonths($i))
            ->map(fn (Carbon $month) => ['label' => $month->format('M'), 'name' => $month->format('F Y'), 'value' => $counts->get($month->format('Y-m'), 0)])->all();
    }

    /** How many players earned something on each of the last 14 days. Imported guest progress is not activity. */
    private function playerDays(): array
    {
        $first = Carbon::parse(Clock::today())->subDays(13);
        $counts = Reward::toBase()->where('source', 'server')->where('day', '>=', $first->format('Y-m-d'))
            ->groupBy('day')->selectRaw('day, count(distinct user_id) as players')->pluck('players', 'day');

        return collect(range(0, 13))->map(fn (int $i) => $first->copy()->addDays($i))
            ->map(fn (Carbon $day) => ['label' => $day->format('j'), 'name' => $day->format('j F'), 'value' => (int) $counts->get($day->format('Y-m-d'), 0)])->all();
    }
}
