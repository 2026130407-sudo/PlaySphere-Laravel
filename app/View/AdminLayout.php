<?php

namespace App\View;

use App\Enums\ArticleStatus;
use App\Models\Admin;
use App\Models\Article;
use Illuminate\View\View;

/** The menu of the admin side: its sections, and the tabs inside a section. Every entry is shown only to those who may open it. */
class AdminLayout
{
    /** Section: text, icon, route, permission, tabs. Tab: text, route, active routes, permission. */
    private const SECTIONS = [
        ['Dashboard', 'speedometer2', 'admin.dashboard', null, []],
        ['Articles', 'journal-text', 'admin.articles.index', 'view-articles', [
            ['All Articles', 'admin.articles.index', 'admin.articles.*', 'view-articles'],
            ['My Submissions', 'admin.submissions.index', 'admin.submissions.*', 'write-articles'],
            ['Review Queue', 'admin.reviews.index', 'admin.reviews.*', 'review-articles'],
            ['Categories', 'admin.categories.index', 'admin.categories.*', 'manage-categories'],
        ]],
        ['Game Management', 'controller', 'admin.games.index', 'view-games', []], // has its own tabs: admin/games/tabs
        ['Users', 'people', 'admin.users.index', 'view-players', []],
        ['Activity Log & Reports', 'clock-history', 'admin.logs.index', null, [
            ['Activity Log', 'admin.logs.index', 'admin.logs.*', null],
            ['Reports', 'admin.reports.index', 'admin.reports.*', null],
        ]],
        ['Administrators', 'shield-lock', 'admin.admins.index', 'manage-admins', []],
    ];

    public function compose(View $view): void
    {
        $me = auth('admin')->user();
        $may = fn (?string $permission) => $permission === null || $me->can($permission);
        $menu = $tabs = [];

        foreach (self::SECTIONS as [$text, $icon, $route, $permission, $parts]) {
            if (! $may($permission)) {
                continue;
            }

            // "admin.games.index" stands for every page of Game Management
            $patterns = $parts ? array_column($parts, 2) : [preg_replace('/\.index$/', '.*', $route)];
            $active = request()->routeIs($patterns);
            $menu[] = ['text' => $text, 'icon' => $icon, 'url' => route($route), 'active' => $active];

            if ($active && $parts) {
                $tabs = array_map(
                    fn (array $part) => ['text' => $part[0], 'url' => route($part[1]), 'active' => request()->routeIs($part[2]), 'count' => $this->waiting($part[1])],
                    array_filter($parts, fn (array $part) => $may($part[3])),
                );
            }
        }

        $view->with(['me' => $me, 'menu' => $menu, 'tabs' => $tabs, 'section' => collect($menu)->firstWhere('active', true)['text'] ?? 'Your account', 'unread' => $this->unread($me)]);
    }

    /** How many articles wait for a review, shown on that tab. */
    private function waiting(string $route): int
    {
        return $route === 'admin.reviews.index' ? Article::where('status', ArticleStatus::Pending)->count() : 0;
    }

    private function unread(Admin $me): int
    {
        return $me->notifications()->whereNull('read_at')->count();
    }
}
