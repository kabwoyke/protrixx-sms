<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Learners\IdCards;
use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\VisibleLearners;
use Spatie\LaravelPdf\Facades\Pdf;
use Spatie\LaravelPdf\PdfBuilder;

/** One learner's ID card, at card size (ID-1). Made on request, never stored. */
final class LearnerIdCardController extends Controller
{
    public function __invoke(Learner $learner, IdCards $cards, VisibleLearners $visible): PdfBuilder
    {
        abort_unless($visible->query()->whereKey($learner->id)->exists(), 404);
        abort_unless($learner->status === 'active' && $learner->processing_restricted_at === null, 404);

        return Pdf::view('pdf.id-cards', $cards->data(collect([$learner])) + ['sheet' => false])
            ->paperSize(85.6, 53.98)
            ->margins(0, 0, 0, 0)
            ->download('id-card-'.str_replace('/', '-', $learner->admission_no).'.pdf');
    }
}
