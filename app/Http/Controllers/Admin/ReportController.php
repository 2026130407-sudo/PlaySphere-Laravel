<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityAction;
use App\Enums\ArticleStatus;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\ArticleCategory;
use App\Services\ActivityLogger;
use App\Services\ArticleReports;
use App\Services\PdfFile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ReportController extends Controller
{
    /** Longer lists are refused, never shortened without notice. */
    public const MAX_ROWS = 500;

    public function index(Request $request): View
    {
        $report = ArticleReports::fromRequest($request);
        $steps = $report->isList()
            ? $report->steps()->paginate(20)->appends(['report' => $report->type->value] + $report->active())
            : null;

        return view('admin.reports.index', [
            'report' => $report,
            'rows' => $steps ? $report->stepRows($steps->items()) : $report->totals(),
            'steps' => $steps,
            'statuses' => ArticleStatus::casesFor($request->user()),
            'categories' => ArticleCategory::orderBy('name')->get(),
            'authors' => ArticleReports::choosesAuthor($request->user())
                ? Admin::whereHas('articles', fn ($query) => $query->countedFor($request->user()))->orderBy('name')->get()
                : null,
        ]);
    }

    public function pdf(Request $request, PdfFile $pdf, ActivityLogger $activity): Response|RedirectResponse
    {
        $report = ArticleReports::fromRequest($request);

        if ($report->isList()) {
            $rows = $report->stepRows($report->steps()->limit(self::MAX_ROWS + 1)->get());

            if ($rows->count() > self::MAX_ROWS) {
                return redirect()->route('admin.reports.index', ['report' => $report->type->value] + $report->active())
                    ->with('error', 'A PDF can contain at most '.self::MAX_ROWS.' rows. Use the filters to shorten the report.');
            }
        } else {
            $rows = $report->totals();
        }

        $words = $report->describe();
        $response = $pdf->stream('admin.pdf.report', ['report' => $report, 'rows' => $rows, 'filters' => $words], 'portrait', $report->type->value.'-report');

        // logged after the PDF was made, so a failed export is not recorded
        $used = implode(', ', array_map(fn (string $name, string $value) => $name.': '.$value, array_keys($words), $words));
        $activity->log($request->user(), ActivityAction::ReportPdf, 'report', 'Exported the '.$report->type->label().' to PDF'.($used ? ' ('.$used.')' : ''));

        return $response;
    }
}
