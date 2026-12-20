<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Learners\IdCards;
use App\Domain\Learners\VisibleLearners;
use Spatie\LaravelPdf\Facades\Pdf;
use Spatie\LaravelPdf\PdfBuilder;

/** ID cards for everyone active in a class, eight to an A4 page for cutting. */
final class ClassIdCardsController extends Controller
{
    public const MAX_CARDS = 80;

    public function __invoke(ClassGroup $classGroup, IdCards $cards, VisibleLearners $visible): PdfBuilder
    {
        abort_unless($visible->classes()->whereKey($classGroup->id)->exists(), 404);

        $learners = $visible->query()->where('status', 'active')->whereNull('processing_restricted_at')
            ->whereHas('enrolments', fn ($e) => $e->where('class_group_id', $classGroup->id)->where('status', 'active'))
            ->orderBy('last_name')->orderBy('first_name')->limit(self::MAX_CARDS)->get();
        abort_if($learners->isEmpty(), 404);

        return Pdf::view('pdf.id-cards', $cards->data($learners->toBase()) + ['sheet' => true])
            ->format('a4')
            ->margins(10, 10, 10, 10)
            ->download('id-cards-'.$classGroup->id.'.pdf');
    }
}
