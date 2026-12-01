<?php

namespace App\Services\Pdf;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

final class PdfRenderer
{
    public function download(PdfDocument $document): Response
    {
        return $this->render($document)->download($document->filename());
    }

    public function stream(PdfDocument $document): Response
    {
        return $this->render($document)->stream($document->filename());
    }

    private function render(PdfDocument $document): \Barryvdh\DomPDF\PDF
    {
        return Pdf::setOptions([
            'chroot' => [public_path(), storage_path('fonts')],
            'defaultFont' => 'DejaVu Serif',
            'isFontSubsettingEnabled' => true,
            'isPhpEnabled' => false,
            'isRemoteEnabled' => false,
        ])
            ->loadView($document->view(), $document->viewData())
            ->setPaper($document->paperSize(), $document->orientation());
    }
}
