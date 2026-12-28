<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

/** Makes a PDF from a view that extends pdf.layout, with page numbers. */
class PdfFile
{
    public function stream(string $view, array $data, string $orientation, string $name): Response
    {
        $now = now()->timezone(config('app.display_timezone'));
        $pdf = Pdf::loadView($view, $data + ['generatedAt' => $now])->setPaper('a4', $orientation);
        $pdf->render();

        // the number of pages is only known after rendering, so the page numbers are written last
        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
        $pages = $canvas->get_page_count();
        // ends at the right margin (36 points), on the line of the date in the layout's footer
        $left = $canvas->get_width() - 36 - $dompdf->getFontMetrics()->getTextWidth("Page $pages of $pages", $font, 7.5);
        $canvas->page_text($left, $canvas->get_height() - 28.5, 'Page {PAGE_NUM} of {PAGE_COUNT}', $font, 7.5, [0.29, 0.25, 0.46]);

        // shown in the browser, where it can be read, printed or saved
        return $pdf->stream($name.'-'.$now->format('Y-m-d').'.pdf');
    }
}
