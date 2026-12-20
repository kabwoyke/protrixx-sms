<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\School\LogoDataUri;
use App\Domain\School\Models\Term;
use App\Domain\Timetable\Models\Room;
use App\Domain\Timetable\TimetableView;
use Spatie\LaravelPdf\Facades\Pdf;
use Spatie\LaravelPdf\PdfBuilder;

/** A term's timetable on one landscape A4 page, for a class, a teacher or a room. */
final class TimetablePrintController extends Controller
{
    public function __construct(private readonly TimetableView $view, private readonly LogoDataUri $logo) {}

    public function classTimetable(Term $term, ClassGroup $classGroup): PdfBuilder
    {
        abort_unless($classGroup->academic_year_id === $term->academic_year_id, 404);

        return $this->pdf($term, 'class_group_id', $classGroup->id, $classGroup->load(['level', 'stream'])->displayName());
    }

    public function teacher(Term $term, SchoolMembership $membership): PdfBuilder
    {
        return $this->pdf($term, 'teacher_membership_id', $membership->id, (string) $membership->load('user')->user?->name);
    }

    public function room(Term $term, Room $room): PdfBuilder
    {
        return $this->pdf($term, 'room_id', $room->id, $room->name);
    }

    /** @param 'class_group_id'|'teacher_membership_id'|'room_id' $column */
    private function pdf(Term $term, string $column, string $id, string $title): PdfBuilder
    {
        $school = Tenant::current();

        return Pdf::view('pdf.timetable', $this->view->for($term, $column, $id) + [
            'school' => $school,
            'logo' => $this->logo->for($school),
            'title' => $title,
            'term' => $term->load('academicYear'),
            'column' => $column,
        ])->format('a4')->landscape()->margins(8, 8, 8, 8)->download('timetable-'.$id.'.pdf');
    }
}
