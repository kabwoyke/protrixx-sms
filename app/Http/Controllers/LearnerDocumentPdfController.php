<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Learners\Models\Learner;
use App\Domain\Reports\Actions\BuildLearnerDocument;
use Spatie\LaravelPdf\Facades\Pdf;
use Spatie\LaravelPdf\PdfBuilder;

final class LearnerDocumentPdfController extends Controller
{
    public function __invoke(Learner $learner, string $kind, BuildLearnerDocument $build): PdfBuilder
    {
        $document = $build->handle($learner, $kind);

        return Pdf::view($document['view'], $document['data'])->format('a4')
            ->download($kind.'-'.str_replace('/', '-', $learner->admission_no).'.pdf');
    }
}
