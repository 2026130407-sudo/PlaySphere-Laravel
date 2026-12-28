<?php

namespace App\Services;

use App\Enums\ArticleStatus;
use App\Enums\ReportType;
use App\Enums\SubmissionAction;
use App\Models\Admin;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\ArticleSubmissionHistory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** The figures of the reports, straight from the database. The page and the PDF both use this class. */
class ArticleReports
{
    /** @param array{from: string, to: string, status: string, category: string, author: string} $filters */
    private function __construct(public readonly ReportType $type, public readonly array $filters, private Admin $admin) {}

    /** Reads the report and its filters from the address. Anything unusable is ignored. */
    public static function fromRequest(Request $request): self
    {
        $text = fn (string $key) => is_string($request->query($key)) ? $request->query($key) : '';
        $admin = $request->user();

        return new self(ReportType::tryFrom($text('report')) ?? ReportType::Summary, [
            'from' => DayRange::day($request, 'from'),
            'to' => DayRange::day($request, 'to'),
            'status' => ArticleStatus::tryFrom($text('status'))?->value ?? '',
            'category' => ctype_digit($text('category')) ? $text('category') : '',
            // someone who only gets their own articles has no use for this filter
            'author' => self::choosesAuthor($admin) && ctype_digit($text('author')) ? $text('author') : '',
        ], $admin);
    }

    public static function choosesAuthor(Admin $admin): bool
    {
        return $admin->can('view-submissions');
    }

    public function active(): array
    {
        return array_filter($this->filters, fn (string $value) => $value !== '');
    }

    /** The filters in words, for the PDF. */
    public function describe(): array
    {
        $date = fn (string $day) => date('j M Y', strtotime($day));
        $words = [
            'from' => ['From', $date],
            'to' => ['To', $date],
            'status' => ['Status', fn (string $value) => ArticleStatus::from($value)->label()],
            'category' => ['Category', fn (string $value) => ArticleCategory::find($value)?->name ?? 'Unknown category'],
            'author' => ['Author', fn (string $value) => Admin::find($value)?->name ?? 'Unknown author'],
        ];

        return collect($this->active())->mapWithKeys(fn (string $value, string $key) => [$words[$key][0] => $words[$key][1]($value)])->all();
    }

    /** Which articles the report is about. */
    public function scopeText(): string
    {
        return match (true) {
            $this->admin->can('edit-all-articles') => 'All articles',
            $this->admin->can('view-submissions') => 'Submitted, returned and published articles; drafts are not included',
            default => 'Articles written by '.$this->admin->name,
        };
    }

    /** Column titles; the first column names the row. */
    public function columns(): array
    {
        return match ($this->type) {
            ReportType::Summary => ['Status', 'Articles'],
            ReportType::Categories => ['Category', ...array_map(fn (ArticleStatus $status) => $status->label(), $this->statuses()), 'Total'],
            ReportType::Submissions => ['Article', 'Submitted by', 'Submission', 'Submission date', 'Current status'],
            ReportType::Reviews => ['Article', 'Reviewer', 'Review action', 'Review date'],
        };
    }

    /** Whether the report is a list that can become long. */
    public function isList(): bool
    {
        return in_array($this->type, [ReportType::Submissions, ReportType::Reviews], true);
    }

    /** The steps of the submission or review report, newest first. */
    public function steps(): Builder
    {
        $actions = $this->type === ReportType::Submissions ? SubmissionAction::SUBMISSIONS : SubmissionAction::REVIEWS;

        return ArticleSubmissionHistory::with(['article', 'admin'])->whereIn('action', $actions)
            ->whereHas('article', fn (Builder $query) => $this->filterArticles($query))
            ->tap(fn (Builder $query) => DayRange::apply($query, 'created_at', $this->filters['from'], $this->filters['to']))
            ->latest('id');
    }

    /** One line of cells per step. A cell is a text, a date, a status or an article. */
    public function stepRows(iterable $steps): Collection
    {
        return collect($steps)->map(fn (ArticleSubmissionHistory $step) => $this->type === ReportType::Submissions
            ? [$step->article, $step->admin?->name ?? 'Removed account', $step->action->label(), $step->created_at, $step->article->status]
            : [$step->article, $step->admin?->name ?? 'Removed account', $step->action->label(), $step->created_at]);
    }

    /** The lines of the summary or category report; the last line is the total. */
    public function totals(): Collection
    {
        $counts = $this->filterArticles(Article::query())
            ->tap(fn (Builder $query) => DayRange::apply($query, 'created_at', $this->filters['from'], $this->filters['to']))
            ->toBase()->selectRaw('category_id, status, count(*) as total')->groupBy('category_id', 'status')->get();
        $statuses = $this->statuses();

        if ($this->type === ReportType::Summary) {
            return collect($statuses)->map(fn (ArticleStatus $status) => [$status, (int) $counts->where('status', $status->value)->sum('total')])
                ->push(['Total articles', (int) $counts->sum('total')]);
        }

        $line = fn (string $name, Collection $rows) => [
            $name, ...array_map(fn (ArticleStatus $status) => (int) $rows->where('status', $status->value)->sum('total'), $statuses), (int) $rows->sum('total'),
        ];

        return ArticleCategory::orderBy('name')
            ->when($this->filters['category'] !== '', fn ($query) => $query->whereKey($this->filters['category']))->get()
            ->map(fn (ArticleCategory $category) => $line($category->name, $counts->where('category_id', $category->id)))
            ->push($line('Total', $counts))->values();
    }

    private function statuses(): array
    {
        return ArticleStatus::casesFor($this->admin);
    }

    /** Role, status, category and author. Articles in the bin are never included. */
    private function filterArticles(Builder $query): Builder
    {
        return $query->countedFor($this->admin)->filter(['search' => ''] + $this->filters);
    }
}
