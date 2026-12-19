<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Admissions\AdmissionLetter;
use App\Domain\Admissions\ApplicationStatus;
use App\Domain\Admissions\Models\AdmissionApplication;
use Spatie\LaravelPdf\Facades\Pdf;
use Spatie\LaravelPdf\PdfBuilder;

/** The admission letter, only for an application that was admitted. Made on request, never stored. */
final class AdmissionLetterController extends Controller
{
    public function __invoke(AdmissionApplication $application, AdmissionLetter $letter): PdfBuilder
    {
        abort_unless($application->status === ApplicationStatus::Admitted && $application->learner !== null, 404);

        return Pdf::view('pdf.admission-letter', $letter->data($application))
            ->format('a4')
            ->download('admission-letter-'.str_replace('/', '-', $application->learner->admission_no).'.pdf');
    }
}
